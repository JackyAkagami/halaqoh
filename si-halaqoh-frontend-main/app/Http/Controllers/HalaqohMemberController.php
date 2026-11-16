<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class HalaqohMemberController extends Controller
{
    private function getContext(): array
    {
        $yearId = 'e3bf1f18-7c76-460b-b2f8-96182e3be211';
        $semesterId = '1dc6d41a-28cd-4a39-8f68-8eda596d39c2';

        $resY = ApiService::getAcademicYears(['limit' => 20]);
        if ($resY->successful()) {
            foreach ($resY->json('data') ?? [] as $y) {
                if (!empty($y['is_active'])) {
                    $yearId = $y['id'];
                    break;
                }
            }
        }

        $resS = ApiService::getSemesters(['academic_year_id' => $yearId, 'limit' => 20]);
        if ($resS->successful()) {
            $semesters = $resS->json('data') ?? [];
            if (!empty($semesters[0]['id'])) {
                $semesterId = $semesters[0]['id'];
            }
        }

        return [$yearId, $semesterId];
    }

    public function index(Request $request)
    {
        [$yearId, $semesterId] = $this->getContext();
        
        // Ambil daftar halaqoh
        $resHalaqoh = ApiService::getHalaqoh([
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'limit' => 100,
        ]);
        $halaqohList = $resHalaqoh->successful() ? ($resHalaqoh->json('data') ?? []) : [];

        $selectedHalaqohId = $request->query('halaqoh_id');
        if (!$selectedHalaqohId && !empty($halaqohList[0]['id'])) {
            $selectedHalaqohId = $halaqohList[0]['id'];
        }

        // Ambil anggota halaqoh terpilih
        $members = [];
        $memberStudentIds = [];
        if ($selectedHalaqohId) {
            $resMembers = ApiService::getHalaqohMembers($selectedHalaqohId, ['limit' => 100]);
            if ($resMembers->successful()) {
                foreach ($resMembers->json('data') ?? [] as $m) {
                    $st = $m['student'] ?? [];
                    if (!empty($st['id'])) {
                        $memberStudentIds[] = $st['id'];
                        $members[] = [
                            'student_id' => $st['id'],
                            'nis' => $st['nis'] ?? '-',
                            'nama' => $st['full_name'] ?? '-',
                            'joined_at' => $m['joined_at'] ?? '-',
                        ];
                    }
                }
            }
        }

        // Ambil semua santri untuk dropdown alokasi anggota baru
        $resStudents = ApiService::getStudents(['limit' => 200]);
        $availableStudents = [];
        if ($resStudents->successful()) {
            foreach ($resStudents->json('data') ?? [] as $s) {
                if (!in_array($s['id'], $memberStudentIds)) {
                    $availableStudents[] = [
                        'id' => $s['id'],
                        'nama' => $s['full_name'] ?? '-',
                        'nis' => $s['nis'] ?? '-',
                    ];
                }
            }
        }

        return view('data-master.halaqoh-members', array_merge($this->getAuthUser(), [
            'halaqohList' => $halaqohList,
            'selectedHalaqohId' => $selectedHalaqohId,
            'members' => $members,
            'availableStudents' => $availableStudents,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'halaqoh_id' => 'required|uuid',
            'student_ids' => 'required|array',
            'student_ids.*' => 'uuid',
        ]);

        $res = ApiService::addHalaqohMembers($data['halaqoh_id'], $data['student_ids']);

        if ($res->successful()) {
            return redirect('/data-master/halaqoh-members?halaqoh_id=' . $data['halaqoh_id'])
                ->with('sukses', 'Santri berhasil dialokasikan ke kelompok halaqoh.');
        }

        $msg = $res->json('message') ?? 'Gagal menambahkan anggota.';
        return back()->withErrors(['error' => $msg]);
    }

    public function destroy(Request $request, $halaqohId, $studentId)
    {
        $res = ApiService::removeHalaqohMember($halaqohId, $studentId);

        if ($res->successful() || $res->status() === 204) {
            return redirect('/data-master/halaqoh-members?halaqoh_id=' . $halaqohId)
                ->with('sukses', 'Santri berhasil dikeluarkan dari kelompok halaqoh.');
        }

        return back()->withErrors(['error' => 'Gagal mengeluarkan santri.']);
    }
}
