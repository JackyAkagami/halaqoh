<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class HalaqohController extends Controller
{
    private function getContext(): array
    {
        $yearId = 'e3bf1f18-7c76-460b-b2f8-96182e3be211';
        $yearName = 'Aktif';
        $semesterId = '1dc6d41a-28cd-4a39-8f68-8eda596d39c2';
        $semesterName = 'Semester 1';

        $resY = ApiService::getAcademicYears(['limit' => 20]);
        if ($resY->successful()) {
            foreach ($resY->json('data') ?? [] as $y) {
                if (!empty($y['is_active'])) {
                    $yearId = $y['id'];
                    $yearName = $y['name'] ?? 'Aktif';
                    break;
                }
            }
        }

        $resS = ApiService::getSemesters(['academic_year_id' => $yearId, 'limit' => 20]);
        if ($resS->successful()) {
            $semesters = $resS->json('data') ?? [];
            if (!empty($semesters[0]['id'])) {
                $semesterId = $semesters[0]['id'];
                $semesterName = $semesters[0]['name'] ?? 'Semester 1';
            }
        }

        return [$yearId, $yearName, $semesterId, $semesterName];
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
        $teachersRes = ApiService::getTeachers(['limit' => 100]);
        $teacherList = [];
        if ($teachersRes->successful()) {
            foreach ($teachersRes->json('data') ?? [] as $t) {
                $teacherList[$t['id']] = $t['full_name'];
            }
        }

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

                    $halaqoh[$item['id']] = [
                        'id' => $item['id'],
                        'nama' => $item['name'] ?? '-',
                        'materi' => $item['description'] ?? '-',
                        'teacher_id' => $tId,
                        'guru' => $teacherName,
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
        ]);

        [$yearId, , $semesterId] = $this->getContext();

        $teacherId = $data['guru'];
        if (!preg_match('/^[0-9a-fA-F-]{36}$/', $teacherId)) {
            $teachersRes = ApiService::getTeachers(['limit' => 100]);
            foreach ($teachersRes->json('data') ?? [] as $t) {
                if (strcasecmp($t['full_name'], $data['guru']) === 0) {
                    $teacherId = $t['id'];
                    break;
                }
            }
            if (!preg_match('/^[0-9a-fA-F-]{36}$/', $teacherId)) {
                $first = ($teachersRes->json('data') ?? [])[0]['id'] ?? null;
                $teacherId = $first ?: '529c0c2b-d9c4-40d1-9c25-9261ba71adc0';
            }
        }

        $response = ApiService::createHalaqoh([
            'name' => $data['nama'],
            'teacher_id' => $teacherId,
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'description' => $data['materi'] ?? '',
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
        ]);

        $response = ApiService::updateHalaqoh($id, [
            'name' => $data['nama'],
            'description' => $data['materi'] ?? '',
        ]);

        if ($response->successful()) {
            return redirect('/data-master/halaqoh')->with('sukses', 'Data halaqoh berhasil diperbarui di PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal memperbarui halaqoh.';
        return redirect('/data-master/halaqoh')->withErrors(['nama' => $msg]);
    }

    public function destroy(Request $request, $id)
    {
        $response = ApiService::deleteHalaqoh($id);
        if ($response->successful() || $response->status() === 204) {
            return redirect('/data-master/halaqoh')->with('sukses', 'Data halaqoh berhasil dihapus dari PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal menghapus halaqoh dari database.';
        return redirect('/data-master/halaqoh')->withErrors(['error' => $msg]);
    }
}
