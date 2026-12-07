<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;
use App\Services\ApiService;
use App\Support\PengujiHalaqoh;
use Illuminate\Http\Request;

class HalaqohController extends Controller
{
    use ResolvesHalaqohContext;

    /**
     * Tahun ajaran aktif dan semester berjalan (berdasarkan tanggal hari ini),
     * aturan yang sama dengan halaman absensi, nilai, dan anggota halaqoh.
     */
    private function getContext(): array
    {
        [$yearId, $semesterId, $yearName, $semesterName] = $this->currentContext();

        return [$yearId, $yearName ?? 'Aktif', $semesterId, $semesterName ?? 'Semester 1'];
    }

    /** Semua guru (id => nama), untuk pilihan guru pembimbing dan guru penguji. */
    private function daftarGuru(): array
    {
        $list = [];
        foreach ($this->fetchAll(fn ($p) => ApiService::getTeachers($p)) as $t) {
            if (!empty($t['id'])) {
                $list[$t['id']] = $t['full_name'] ?? '-';
            }
        }
        uasort($list, 'strcasecmp');

        return $list;
    }

    public function index(Request $request)
    {
        [$yearId, $yearName, $semesterId, $semesterName] = $this->getContext();
        $response = ApiService::getHalaqoh([
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'limit' => 100,
        ]);

        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir. Silakan login kembali.']);
        }

        // Ambil data guru
        $teacherList = $this->daftarGuru();

        $items = $response->successful() ? ($response->json('data') ?? []) : [];

        $halaqoh = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (isset($item['id'])) {
                    $tId = $item['teacher_id'] ?? null;
                    $teacherName = '-';
                    if (!empty($item['teacher']['full_name'])) {
                        $teacherName = $item['teacher']['full_name'];
                    } elseif ($tId && isset($teacherList[$tId])) {
                        $teacherName = $teacherList[$tId];
                    }

                    // Guru penguji disimpan sebagai penanda di akhir deskripsi (lihat PengujiHalaqoh).
                    $deskripsi = PengujiHalaqoh::pisah($item['description'] ?? '');
                    $pengujiId = $deskripsi['id'];

                    $halaqoh[$item['id']] = [
                        'id' => $item['id'],
                        'nama' => $item['name'] ?? '-',
                        'materi' => $deskripsi['materi'],
                        'teacher_id' => $tId,
                        'guru' => $teacherName,
                        'penguji_id' => $pengujiId,
                        'penguji' => $pengujiId ? ($teacherList[$pengujiId] ?? $deskripsi['nama'] ?? '-') : null,
                        'is_active' => isset($item['is_active']) ? (bool)$item['is_active'] : true,
                    ];
                }
            }
        }

        $editId = $request->query('edit');

        return view('data-master.halaqoh', array_merge($this->getAuthUser(), [
            'halaqoh' => $halaqoh,
            'daftarGuru' => $teacherList,
            'periodLabel' => $yearName . ' (' . $semesterName . ')',
            'editId' => $editId,
            'editData' => $editId && isset($halaqoh[$editId]) ? $halaqoh[$editId] : null,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:120',
            'materi' => 'nullable|string',
            'guru' => 'required|string',
            'penguji' => 'required|uuid',
        ]);

        $daftarGuru = $this->daftarGuru();
        if (!isset($daftarGuru[$data['penguji']])) {
            return redirect('/data-master/halaqoh')->withInput()->withErrors(['penguji' => 'Guru penguji tidak ditemukan. Pilih guru dari daftar yang tersedia.']);
        }

        [$yearId, , $semesterId] = $this->getContext();

        $teacherId = $data['guru'];
        if (!preg_match('/^[0-9a-fA-F-]{36}$/', $teacherId)) {
            foreach ($daftarGuru as $gId => $gNama) {
                if (strcasecmp($gNama, $data['guru']) === 0) {
                    $teacherId = $gId;
                    break;
                }
            }
            if (!preg_match('/^[0-9a-fA-F-]{36}$/', $teacherId)) {
                // Jangan diam-diam menunjuk guru lain: lebih baik gagal dengan pesan jelas.
                return redirect('/data-master/halaqoh')->withErrors(['nama' => 'Guru pembimbing tidak ditemukan. Pilih guru dari daftar yang tersedia.']);
            }
        }

        $response = ApiService::createHalaqoh([
            'name' => $data['nama'],
            'teacher_id' => $teacherId,
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'description' => PengujiHalaqoh::gabung($data['materi'] ?? '', $data['penguji'], $daftarGuru[$data['penguji']]),
        ]);

        if ($response->successful()) {
            return redirect('/data-master/halaqoh')->with('sukses', 'Data halaqoh berhasil ditambahkan ke PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal menambahkan halaqoh ke server.';
        return redirect('/data-master/halaqoh')->withErrors(['nama' => $msg]);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:120',
            'materi' => 'nullable|string',
            'penguji' => 'required|uuid',
        ]);

        $daftarGuru = $this->daftarGuru();
        if (!isset($daftarGuru[$data['penguji']])) {
            return redirect('/data-master/halaqoh?edit=' . $id)->withInput()->withErrors(['penguji' => 'Guru penguji tidak ditemukan. Pilih guru dari daftar yang tersedia.']);
        }

        $response = ApiService::updateHalaqoh($id, [
            'name' => $data['nama'],
            'description' => PengujiHalaqoh::gabung($data['materi'] ?? '', $data['penguji'], $daftarGuru[$data['penguji']]),
        ]);

        if ($response->successful()) {
            return redirect('/data-master/halaqoh')->with('sukses', 'Data halaqoh berhasil diperbarui di PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal memperbarui halaqoh.';
        return redirect('/data-master/halaqoh')->withErrors(['nama' => $msg]);
    }

    /**
     * Halaqoh yang sudah punya anggota atau riwayat tidak boleh dihapus: database menahannya
     * (ON DELETE RESTRICT) supaya riwayat untuk rapor tidak hilang. Dicek dulu agar pesannya jelas.
     *
     * @return string[]
     */
    private function deleteBlockers(string $id): array
    {
        $checks = [
            'anggota' => ApiService::getHalaqohMembers($id, ['limit' => 1]),
            'riwayat absensi' => ApiService::getAttendance(['halaqoh_id' => $id, 'limit' => 1]),
            'riwayat nilai' => ApiService::getAssessments(['halaqoh_id' => $id, 'limit' => 1]),
            'progres Iqra' => ApiService::getIqraProgress(['halaqoh_id' => $id, 'limit' => 1]),
            'penilaian tahfidz' => ApiService::getTahfidzAssessments(['halaqoh_id' => $id, 'limit' => 1]),
        ];

        $found = [];
        foreach ($checks as $label => $res) {
            if (!$res->successful()) {
                continue;
            }
            $total = (int) ($res->json('meta.total') ?? count($res->json('data') ?? []));
            if ($total > 0) {
                $found[] = $label === 'anggota' ? $total . ' anggota' : $label;
            }
        }
        return $found;
    }

    public function destroy(Request $request, $id)
    {
        $detail = ApiService::getHalaqohDetail($id);
        $nama = $detail->successful() ? ($detail->json('data.name') ?? 'ini') : 'ini';

        $blockers = $this->deleteBlockers($id);
        if ($blockers) {
            return redirect('/data-master/halaqoh')->withErrors([
                'error' => "Halaqoh {$nama} tidak dapat dihapus karena masih memiliki " . implode(', ', $blockers)
                    . '. Gunakan tombol Nonaktifkan agar riwayatnya tetap aman untuk rapor.',
            ]);
        }

        $response = ApiService::deleteHalaqoh($id);

        if ($response->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        if ($response->successful() || $response->status() === 204) {
            return redirect('/data-master/halaqoh')->with('sukses', 'Data halaqoh berhasil dihapus dari PostgreSQL.');
        }

        $msg = $response->status() >= 500 || $response->status() === 409
            ? "Halaqoh {$nama} gagal dihapus karena masih terkait data lain. Gunakan tombol Nonaktifkan sebagai gantinya."
            : $this->apiFailure($response, 'Gagal menghapus halaqoh dari database.');

        return redirect('/data-master/halaqoh')->withErrors(['error' => $msg]);
    }

    /** Nonaktifkan atau aktifkan kembali sebuah halaqoh tanpa menghapus riwayatnya. */
    public function toggleStatus(Request $request, $id)
    {
        $data = $request->validate(['is_active' => 'required|in:0,1']);
        $active = (string) $data['is_active'] === '1';

        $detail = ApiService::getHalaqohDetail($id);
        if ($detail->status() === 401) {
            return $this->sessionExpiredRedirect();
        }
        if (!$detail->successful()) {
            return redirect('/data-master/halaqoh')->withErrors(['error' => 'Halaqoh tidak ditemukan. Muat ulang halaman lalu coba lagi.']);
        }

        $g = $detail->json('data') ?? [];

        // Backend mengganti nama dan deskripsi pada setiap update, jadi nilai lama dikirim ulang apa adanya.
        $res = ApiService::updateHalaqoh($id, [
            'name' => $g['name'] ?? '',
            'description' => $g['description'] ?? '',
            'is_active' => $active,
        ]);

        if ($res->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        if ($res->successful()) {
            $nama = $g['name'] ?? 'Halaqoh';
            return redirect('/data-master/halaqoh')->with('sukses', $active
                ? "Halaqoh {$nama} diaktifkan kembali."
                : "Halaqoh {$nama} dinonaktifkan. Halaqoh ini tidak muncul lagi di halaman guru, riwayatnya tetap tersimpan.");
        }

        return redirect('/data-master/halaqoh')->withErrors(['error' => $this->apiFailure($res, 'Gagal mengubah status halaqoh.')]);
    }
}
