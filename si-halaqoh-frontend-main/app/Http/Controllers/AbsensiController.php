<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;
use App\Services\ApiService;
use App\Support\Labels;
use Illuminate\Http\Request;

class AbsensiController extends Controller
{
    use ResolvesHalaqohContext;

    /** Absensi yang sudah tersimpan untuk satu kelompok pada satu tanggal. */
    private function attendanceOn(string $groupId, string $date): array
    {
        return $this->fetchAll(fn ($p) => ApiService::getAttendance($p), [
            'halaqoh_id' => $groupId,
            'start_date' => $date,
            'end_date' => $date,
        ]);
    }

    public function index(Request $request)
    {
        $groups = $this->visibleGroups();
        $selected = $this->pickGroup($groups, $request->query('halaqoh_id'));
        $tanggal = $this->validDate($request->query('tanggal'), date('Y-m-d'));

        $santri = [];
        $statusByStudent = [];
        $riwayat = [];

        if ($selected) {
            $santri = $this->membersOf($selected['id']);

            // Status yang sudah tersimpan pada tanggal terpilih, supaya form menampilkan data nyata.
            foreach ($this->attendanceOn($selected['id'], $tanggal) as $a) {
                $statusByStudent[$a['student_id']] = $a['status'];
            }

            $res = ApiService::getAttendance(['halaqoh_id' => $selected['id'], 'limit' => 50]);
            $raw = $res->successful() ? ($res->json('data') ?? []) : [];

            $known = [];
            foreach ($santri as $s) {
                $known[$s['student_id']] = $s['nama'];
            }
            $names = $this->resolveStudentNames(array_column($raw, 'student_id'), $known);

            foreach ($raw as $item) {
                $riwayat[] = [
                    'tanggal' => $item['attendance_date'] ?? '-',
                    'nama' => $names[$item['student_id'] ?? ''] ?? 'Santri',
                    'status' => $item['status'] ?? '',
                ];
            }
        }

        return view('guru.absensi', array_merge($this->getAuthUser(), [
            'groups' => $groups,
            'selectedGroup' => $selected,
            'santri' => $santri,
            'tanggal' => $tanggal,
            'statusByStudent' => $statusByStudent,
            'riwayat' => $riwayat,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'halaqoh_id' => 'required|uuid',
            'tanggal' => 'required|date_format:Y-m-d',
            'status' => 'required|array',
            'status.*' => 'required|in:' . implode(',', Labels::ATTENDANCE_STATUSES),
        ]);

        $groups = $this->visibleGroups();
        $group = collect($groups)->firstWhere('id', $data['halaqoh_id']);
        if (!$group) {
            return back()->withErrors(['error' => 'Kelompok halaqoh tidak ditemukan. Muat ulang halaman lalu coba lagi.']);
        }

        // Hanya santri yang benar-benar anggota kelompok ini yang diterima (tidak percaya input form).
        $memberNames = [];
        foreach ($this->membersOf($group['id']) as $m) {
            $memberNames[$m['student_id']] = $m['nama'];
        }

        // Absensi yang sudah ada pada tanggal itu diperbarui, bukan ditolak sebagai duplikat.
        $existing = [];
        foreach ($this->attendanceOn($group['id'], $data['tanggal']) as $a) {
            $existing[$a['student_id']] = ['id' => $a['id'], 'status' => $a['status']];
        }

        $toCreate = [];
        $updated = 0;
        $unchanged = 0;
        $errors = [];

        foreach ($data['status'] as $studentId => $status) {
            if (!isset($memberNames[$studentId])) {
                continue;
            }

            $payload = [
                'student_id' => $studentId,
                'halaqoh_group_id' => $group['id'],
                'attendance_date' => $data['tanggal'],
                'status' => $status,
                'note' => $status === 'HADIR' ? 'Hadir tepat waktu' : '',
            ];

            if (isset($existing[$studentId])) {
                if ($existing[$studentId]['status'] === $status) {
                    $unchanged++;
                    continue;
                }
                $res = ApiService::updateAttendance($existing[$studentId]['id'], $payload);
                if ($res->status() === 401) {
                    return $this->sessionExpiredRedirect();
                }
                if ($res->successful()) {
                    $updated++;
                } else {
                    $errors[] = $memberNames[$studentId] . ': ' . $this->apiFailure($res, 'gagal diperbarui');
                }
                continue;
            }

            $toCreate[] = $payload;
        }

        $created = 0;
        if ($toCreate) {
            $res = ApiService::createAttendanceBulk($toCreate);
            if ($res->status() === 401) {
                return $this->sessionExpiredRedirect();
            }
            if ($res->successful()) {
                $created = count($toCreate);
            } else {
                $errors[] = 'Absensi baru gagal disimpan: ' . $this->apiFailure($res, 'terjadi kesalahan pada server');
            }
        }

        $redirect = redirect('/guru/absensi?' . http_build_query([
            'halaqoh_id' => $group['id'],
            'tanggal' => $data['tanggal'],
        ]));

        if ($created + $updated === 0 && $errors) {
            return $redirect->withErrors(['error' => $errors]);
        }

        $tglLabel = date('d/m/Y', strtotime($data['tanggal']));
        $parts = [];
        if ($created) {
            $parts[] = $created . ' baru';
        }
        if ($updated) {
            $parts[] = $updated . ' diperbarui';
        }
        if ($unchanged) {
            $parts[] = $unchanged . ' tidak berubah';
        }
        if (!$parts) {
            $parts[] = 'tidak ada perubahan';
        }

        $redirect = $redirect->with('sukses', 'Absensi ' . $group['name'] . ' tanggal ' . $tglLabel . ' tersimpan (' . implode(', ', $parts) . ').');

        return $errors ? $redirect->withErrors(['error' => $errors]) : $redirect;
    }
}
