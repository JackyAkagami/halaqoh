<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;
use App\Services\ApiService;
use Illuminate\Http\Request;

class TahfidzAssessmentController extends Controller
{
    use ResolvesHalaqohContext;

    private function materials(): array
    {
        return $this->fetchAll(fn ($p) => ApiService::getTahfidzMaterials($p));
    }

    public function index(Request $request)
    {
        $groups = $this->visibleGroups();
        $selected = $this->pickGroup($groups, $request->query('halaqoh_id'));

        $materials = $this->materials();
        $santri = [];
        $records = [];

        if ($selected) {
            $santri = $this->membersOf($selected['id']);

            $res = ApiService::getTahfidzAssessments(['halaqoh_id' => $selected['id'], 'limit' => 100]);
            $raw = $res->successful() ? ($res->json('data') ?? []) : [];

            // Backend tidak menyertakan objek student maupun material; keduanya dicocokkan sendiri.
            $known = [];
            foreach ($santri as $s) {
                $known[$s['student_id']] = $s['nama'];
            }
            $names = $this->resolveStudentNames(array_column($raw, 'student_id'), $known);

            $materialNames = [];
            foreach ($materials as $m) {
                $materialNames[$m['id']] = $m['name'] ?? '-';
            }

            foreach ($raw as $r) {
                $r['nama'] = $names[$r['student_id'] ?? ''] ?? 'Santri';
                $r['surah'] = $materialNames[$r['tahfidz_material_id'] ?? ''] ?? '-';
                $records[] = $r;
            }
        }

        // Mode edit: ?edit=<id penilaian>. Hanya penilaian dari kelompok terpilih yang bisa diedit.
        $editData = null;
        $editId = $request->query('edit');
        if ($editId) {
            foreach ($records as $r) {
                if (($r['id'] ?? null) === $editId) {
                    $editData = [
                        'id' => $r['id'],
                        'student_id' => $r['student_id'] ?? '',
                        'tahfidz_material_id' => $r['tahfidz_material_id'] ?? '',
                        'score' => $r['score'] ?? '',
                        'status' => $r['status'] ?? 'COMPLETED',
                        'assessed_at' => substr((string) ($r['assessed_at'] ?? ''), 0, 10),
                        'note' => $r['note'] ?? '',
                    ];
                    break;
                }
            }
        }

        return view('guru.tahfidz', array_merge($this->getAuthUser(), [
            'groups' => $groups,
            'selectedGroup' => $selected,
            'santri' => $santri,
            'materials' => $materials,
            'records' => $records,
            'editData' => $editData,
            'editMissing' => $editId && !$editData,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|uuid',
            'halaqoh_group_id' => 'required|uuid',
            'tahfidz_material_id' => 'required|uuid',
            'score' => 'required|numeric|min:0|max:100',
            'status' => 'required|in:NOT_STARTED,IN_PROGRESS,COMPLETED',
            'assessed_at' => 'required|date',
            'note' => 'nullable|string',
        ]);

        $group = collect($this->visibleGroups())->firstWhere('id', $data['halaqoh_group_id']);
        if (!$group) {
            return back()->withInput()->withErrors(['error' => 'Kelompok halaqoh tidak ditemukan. Muat ulang halaman lalu coba lagi.']);
        }

        $isMember = collect($this->membersOf($group['id']))->contains('student_id', $data['student_id']);
        if (!$isMember) {
            return back()->withInput()->withErrors(['error' => 'Santri tidak terdaftar di kelompok halaqoh yang dipilih.']);
        }

        $payload = [
            'student_id' => $data['student_id'],
            'halaqoh_group_id' => $data['halaqoh_group_id'],
            'tahfidz_material_id' => $data['tahfidz_material_id'],
            'score' => (float) $data['score'],
            'status' => $data['status'],
            'assessed_at' => $data['assessed_at'],
            'note' => $data['note'] ?? '',
        ];

        // Backend hanya mengizinkan satu penilaian per santri per surah per semester.
        // Jika sudah ada, setoran ini memperbarui penilaian tersebut (misal mengulang ujian).
        $params = ['halaqoh_id' => $group['id'], 'student_id' => $data['student_id']];
        if (!empty($group['semester_id'])) {
            $params['semester_id'] = $group['semester_id'];
        }
        $existing = collect($this->fetchAll(fn ($p) => ApiService::getTahfidzAssessments($p), $params))
            ->firstWhere('tahfidz_material_id', $data['tahfidz_material_id']);

        $res = $existing
            ? ApiService::updateTahfidzAssessment($existing['id'], $payload)
            : ApiService::createTahfidzAssessment($payload);

        if ($res->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        if ($res->successful()) {
            return redirect('/guru/tahfidz?halaqoh_id=' . $group['id'])
                ->with('sukses', $existing
                    ? 'Penilaian tahfidz untuk surah ini sudah ada, datanya diperbarui.'
                    : 'Penilaian tahfidz berhasil disimpan ke PostgreSQL.');
        }

        return back()->withInput()->withErrors(['error' => $this->apiFailure($res, 'Gagal menyimpan penilaian tahfidz.')]);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'student_id' => 'required|uuid',
            'halaqoh_group_id' => 'required|uuid',
            'tahfidz_material_id' => 'required|uuid',
            'score' => 'required|numeric|min:0|max:100',
            'status' => 'required|in:NOT_STARTED,IN_PROGRESS,COMPLETED',
            'assessed_at' => 'required|date',
            'note' => 'nullable|string',
        ]);

        $isMember = collect($this->membersOf($data['halaqoh_group_id']))->contains('student_id', $data['student_id']);
        if (!$isMember) {
            return back()->withInput()->withErrors(['error' => 'Santri tidak terdaftar di kelompok halaqoh yang dipilih.']);
        }

        // Backend mengganti seluruh isi penilaian, jadi semua kolom dikirim ulang.
        $res = ApiService::updateTahfidzAssessment($id, [
            'student_id' => $data['student_id'],
            'halaqoh_group_id' => $data['halaqoh_group_id'],
            'tahfidz_material_id' => $data['tahfidz_material_id'],
            'score' => (float) $data['score'],
            'status' => $data['status'],
            'assessed_at' => $data['assessed_at'],
            'note' => $data['note'] ?? '',
        ]);

        if ($res->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        $back = '/guru/tahfidz?halaqoh_id=' . $data['halaqoh_group_id'];

        if ($res->successful()) {
            return redirect($back)->with('sukses', 'Penilaian tahfidz berhasil diperbarui.');
        }
        if ($res->status() === 403) {
            return redirect($back)->withErrors(['error' => 'Anda hanya dapat mengubah penilaian milik kelompok Anda sendiri.']);
        }
        if ($res->status() === 404) {
            return redirect($back)->withErrors(['error' => 'Penilaian tidak ditemukan. Mungkin sudah dihapus.']);
        }
        if ($res->status() === 409) {
            return back()->withInput()->withErrors(['error' => 'Santri tersebut sudah punya penilaian untuk surah ini pada semester ini. Edit atau hapus penilaian yang sudah ada.']);
        }

        return back()->withInput()->withErrors(['error' => $this->apiFailure($res, 'Gagal memperbarui penilaian tahfidz.')]);
    }

    public function destroy(Request $request, string $id)
    {
        $data = $request->validate(['halaqoh_id' => 'required|uuid']);

        $res = ApiService::deleteTahfidzAssessment($id);

        if ($res->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        $back = redirect('/guru/tahfidz?halaqoh_id=' . $data['halaqoh_id']);

        if ($res->successful() || $res->status() === 204) {
            return $back->with('sukses', 'Penilaian tahfidz berhasil dihapus.');
        }
        if ($res->status() === 403) {
            return $back->withErrors(['error' => 'Anda hanya dapat menghapus penilaian milik kelompok Anda sendiri.']);
        }
        if ($res->status() === 404) {
            return $back->withErrors(['error' => 'Penilaian tidak ditemukan. Mungkin sudah dihapus.']);
        }

        return $back->withErrors(['error' => $this->apiFailure($res, 'Gagal menghapus penilaian.')]);
    }
}
