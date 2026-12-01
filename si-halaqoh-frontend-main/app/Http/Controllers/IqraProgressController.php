<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;
use App\Services\ApiService;
use Illuminate\Http\Request;

class IqraProgressController extends Controller
{
    use ResolvesHalaqohContext;

    public function index(Request $request)
    {
        $groups = $this->visibleGroups();
        $selected = $this->pickGroup($groups, $request->query('halaqoh_id'));

        $santri = [];
        $records = [];

        if ($selected) {
            $santri = $this->membersOf($selected['id']);

            $res = ApiService::getIqraProgress(['halaqoh_id' => $selected['id'], 'limit' => 100]);
            $raw = $res->successful() ? ($res->json('data') ?? []) : [];

            // Backend tidak menyertakan objek student; nama dicocokkan dari anggota kelompok.
            $known = [];
            foreach ($santri as $s) {
                $known[$s['student_id']] = $s['nama'];
            }
            $names = $this->resolveStudentNames(array_column($raw, 'student_id'), $known);

            foreach ($raw as $r) {
                $r['nama'] = $names[$r['student_id'] ?? ''] ?? 'Santri';
                $records[] = $r;
            }
        }

        // Mode edit: ?edit=<id catatan>. Hanya catatan dari kelompok terpilih yang bisa diedit.
        $editData = null;
        $editId = $request->query('edit');
        if ($editId) {
            foreach ($records as $r) {
                if (($r['id'] ?? null) === $editId) {
                    $editData = [
                        'id' => $r['id'],
                        'student_id' => $r['student_id'] ?? '',
                        'iqra_level' => $r['iqra_level'] ?? 'IQRA_1',
                        'last_page' => $r['last_page'] ?? 0,
                        'start_date' => substr((string) ($r['start_date'] ?? ''), 0, 10),
                        'completion_date' => substr((string) ($r['completion_date'] ?? ''), 0, 10),
                        'status' => $r['status'] ?? 'IN_PROGRESS',
                        'note' => $r['note'] ?? '',
                    ];
                    break;
                }
            }
        }

        return view('guru.iqra', array_merge($this->getAuthUser(), [
            'groups' => $groups,
            'selectedGroup' => $selected,
            'santri' => $santri,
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
            'iqra_level' => 'required|in:IQRA_1,IQRA_2,IQRA_3,IQRA_4,IQRA_5,IQRA_6,AL_QURAN',
            'start_date' => 'required|date',
            'last_page' => 'required|integer|min:0',
            'status' => 'required|in:IN_PROGRESS,COMPLETED',
            'note' => 'nullable|string',
        ]);

        $isMember = collect($this->membersOf($data['halaqoh_group_id']))->contains('student_id', $data['student_id']);
        if (!$isMember) {
            return back()->withInput()->withErrors(['error' => 'Santri tidak terdaftar di kelompok halaqoh yang dipilih.']);
        }

        $payload = [
            'student_id' => $data['student_id'],
            'halaqoh_group_id' => $data['halaqoh_group_id'],
            'iqra_level' => $data['iqra_level'],
            'start_date' => $data['start_date'],
            'last_page' => (int) $data['last_page'],
            'status' => $data['status'],
            'note' => $data['note'] ?? '',
        ];

        if ($data['status'] === 'COMPLETED') {
            $payload['completion_date'] = date('Y-m-d');
        }

        $res = ApiService::createIqraProgress($payload);

        if ($res->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        if ($res->successful()) {
            return redirect('/guru/iqra?halaqoh_id=' . $data['halaqoh_group_id'])
                ->with('sukses', 'Progres Iqra santri berhasil dicatat ke PostgreSQL.');
        }

        return back()->withInput()->withErrors(['error' => $this->apiFailure($res, 'Gagal mencatat progres Iqra.')]);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'student_id' => 'required|uuid',
            'halaqoh_group_id' => 'required|uuid',
            'iqra_level' => 'required|in:IQRA_1,IQRA_2,IQRA_3,IQRA_4,IQRA_5,IQRA_6,AL_QURAN',
            'start_date' => 'required|date',
            'last_page' => 'required|integer|min:0',
            'status' => 'required|in:IN_PROGRESS,COMPLETED',
            'completion_date' => 'nullable|date',
            'note' => 'nullable|string',
        ]);

        $isMember = collect($this->membersOf($data['halaqoh_group_id']))->contains('student_id', $data['student_id']);
        if (!$isMember) {
            return back()->withInput()->withErrors(['error' => 'Santri tidak terdaftar di kelompok halaqoh yang dipilih.']);
        }

        // Backend mengganti seluruh isi catatan, jadi semua kolom dikirim ulang.
        $payload = [
            'student_id' => $data['student_id'],
            'halaqoh_group_id' => $data['halaqoh_group_id'],
            'iqra_level' => $data['iqra_level'],
            'start_date' => $data['start_date'],
            'last_page' => (int) $data['last_page'],
            'status' => $data['status'],
            'note' => $data['note'] ?? '',
        ];
        if ($data['status'] === 'COMPLETED') {
            $payload['completion_date'] = !empty($data['completion_date']) ? $data['completion_date'] : date('Y-m-d');
        }

        $res = ApiService::updateIqraProgress($id, $payload);

        if ($res->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        $back = '/guru/iqra?halaqoh_id=' . $data['halaqoh_group_id'];

        if ($res->successful()) {
            return redirect($back)->with('sukses', 'Catatan progres Iqra berhasil diperbarui.');
        }

        if ($res->status() === 403) {
            return redirect($back)->withErrors(['error' => 'Anda hanya dapat mengubah catatan milik kelompok Anda sendiri.']);
        }
        if ($res->status() === 404) {
            return redirect($back)->withErrors(['error' => 'Catatan tidak ditemukan. Mungkin sudah dihapus.']);
        }

        return back()->withInput()->withErrors(['error' => $this->apiFailure($res, 'Gagal memperbarui progres Iqra.')]);
    }

    public function destroy(Request $request, string $id)
    {
        $data = $request->validate(['halaqoh_id' => 'required|uuid']);

        $res = ApiService::deleteIqraProgress($id);

        if ($res->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        $back = redirect('/guru/iqra?halaqoh_id=' . $data['halaqoh_id']);

        if ($res->successful() || $res->status() === 204) {
            return $back->with('sukses', 'Catatan progres Iqra berhasil dihapus.');
        }
        if ($res->status() === 403) {
            return $back->withErrors(['error' => 'Anda hanya dapat menghapus catatan milik kelompok Anda sendiri.']);
        }
        if ($res->status() === 404) {
            return $back->withErrors(['error' => 'Catatan tidak ditemukan. Mungkin sudah dihapus.']);
        }

        return $back->withErrors(['error' => $this->apiFailure($res, 'Gagal menghapus catatan.')]);
    }
}
