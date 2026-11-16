<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class KelasController extends Controller
{
    private function getActiveAcademicYear(): array
    {
        $res = ApiService::getAcademicYears(['limit' => 20]);
        if ($res->successful()) {
            $years = $res->json('data') ?? [];
            foreach ($years as $y) {
                if (!empty($y['is_active'])) {
                    return [$y['id'], $y['name'] ?? 'Aktif'];
                }
            }
            if (!empty($years[0]['id'])) {
                return [$years[0]['id'], $years[0]['name'] ?? '-'];
            }
        }
        return ['e3bf1f18-7c76-460b-b2f8-96182e3be211', '2024/2025'];
    }

    public function index(Request $request)
    {
        [$yearId, $yearName] = $this->getActiveAcademicYear();
        $response = ApiService::getClasses(['academic_year_id' => $yearId, 'limit' => 100]);

        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir. Silakan login kembali.']);
        }

        // Ambil daftar guru untuk dropdown wali kelas dan lookup nama
        $teachersRes = ApiService::getTeachers(['limit' => 100]);
        $teacherList = [];
        if ($teachersRes->successful()) {
            foreach ($teachersRes->json('data') ?? [] as $t) {
                $teacherList[$t['id']] = $t['full_name'];
            }
        }

        $items = $response->successful() ? ($response->json('data') ?? []) : [];

        $kelas = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (isset($item['id'])) {
                    $homeroomId = $item['homeroom_teacher_id'] ?? null;
                    $homeroomName = '-';
                    if (!empty($item['homeroom_teacher']['full_name'])) {
                        $homeroomName = $item['homeroom_teacher']['full_name'];
                    } elseif ($homeroomId && isset($teacherList[$homeroomId])) {
                        $homeroomName = $teacherList[$homeroomId];
                    }

                    $kelas[$item['id']] = [
                        'id' => $item['id'],
                        'nama' => $item['name'] ?? '-',
                        'level' => $item['level'] ?? '-',
                        'homeroom_teacher_id' => $homeroomId,
                        'wali' => $homeroomName,
                        'academic_year_id' => $item['academic_year_id'] ?? $yearId,
                        'academic_year_name' => $yearName,
                    ];
                }
            }
        }

        $editId = $request->query('edit');

        return view('data-master.kelas', array_merge($this->getAuthUser(), [
            'kelas' => $kelas,
            'daftarGuru' => $teacherList,
            'activeYearName' => $yearName,
            'editId' => $editId,
            'editData' => $editId && isset($kelas[$editId]) ? $kelas[$editId] : null,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:80',
            'level' => 'required|string|max:40',
            'homeroom_teacher_id' => 'nullable|string',
        ]);

        [$yearId] = $this->getActiveAcademicYear();

        $payload = [
            'name' => $data['nama'],
            'level' => $data['level'],
            'academic_year_id' => $yearId,
        ];

        if (!empty($data['homeroom_teacher_id']) && preg_match('/^[0-9a-fA-F-]{36}$/', $data['homeroom_teacher_id'])) {
            $payload['homeroom_teacher_id'] = $data['homeroom_teacher_id'];
        }

        $response = ApiService::createClass($payload);

        if ($response->successful()) {
            return redirect('/data-master/kelas')->with('sukses', 'Data kelas berhasil ditambahkan ke PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal menambahkan kelas ke server.';
        return redirect('/data-master/kelas')->withErrors(['nama' => $msg]);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:80',
            'level' => 'required|string|max:40',
            'homeroom_teacher_id' => 'nullable|string',
        ]);

        [$yearId] = $this->getActiveAcademicYear();

        $payload = [
            'name' => $data['nama'],
            'level' => $data['level'],
            'academic_year_id' => $yearId,
        ];

        if (!empty($data['homeroom_teacher_id']) && preg_match('/^[0-9a-fA-F-]{36}$/', $data['homeroom_teacher_id'])) {
            $payload['homeroom_teacher_id'] = $data['homeroom_teacher_id'];
        }

        $response = ApiService::updateClass($id, $payload);

        if ($response->successful()) {
            return redirect('/data-master/kelas')->with('sukses', 'Data kelas berhasil diperbarui di PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal memperbarui kelas.';
        return redirect('/data-master/kelas')->withErrors(['nama' => $msg]);
    }

    public function destroy(Request $request, $id)
    {
        $response = ApiService::deleteClass($id);
        if ($response->successful() || $response->status() === 204) {
            return redirect('/data-master/kelas')->with('sukses', 'Data kelas berhasil dihapus dari PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal menghapus kelas dari database.';
        return redirect('/data-master/kelas')->withErrors(['error' => $msg]);
    }
}
