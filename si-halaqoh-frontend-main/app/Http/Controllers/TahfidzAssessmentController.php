<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class TahfidzAssessmentController extends Controller
{
    private function getGuruStudents(): array
    {
        $resHalaqoh = ApiService::getHalaqoh(['limit' => 50]);
        $groups = $resHalaqoh->successful() ? ($resHalaqoh->json('data') ?? []) : [];

        $students = [];
        foreach ($groups as $g) {
            $resMembers = ApiService::getHalaqohMembers($g['id'], ['limit' => 100]);
            if ($resMembers->successful()) {
                foreach ($resMembers->json('data') ?? [] as $m) {
                    $st = $m['student'] ?? [];
                    if (!empty($st['id'])) {
                        $students[$st['id']] = [
                            'student_id' => $st['id'],
                            'halaqoh_id' => $g['id'],
                            'nama' => $st['full_name'] ?? '-',
                            'nis' => $st['nis'] ?? '-',
                            'halaqoh_name' => $g['name'],
                        ];
                    }
                }
            }
        }
        return $students;
    }

    public function index(Request $request)
    {
        $students = $this->getGuruStudents();
        
        $resMat = ApiService::getTahfidzMaterials(['limit' => 100]);
        $materials = $resMat->successful() ? ($resMat->json('data') ?? []) : [];

        $resTahfidz = ApiService::getTahfidzAssessments(['limit' => 100]);
        $records = $resTahfidz->successful() ? ($resTahfidz->json('data') ?? []) : [];

        return view('guru.tahfidz', array_merge($this->getAuthUser(), [
            'students' => $students,
            'materials' => $materials,
            'records' => $records,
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

        $payload = [
            'student_id' => $data['student_id'],
            'halaqoh_group_id' => $data['halaqoh_group_id'],
            'tahfidz_material_id' => $data['tahfidz_material_id'],
            'score' => (float)$data['score'],
            'status' => $data['status'],
            'assessed_at' => $data['assessed_at'],
            'note' => $data['note'] ?? '',
        ];

        $res = ApiService::createTahfidzAssessment($payload);

        if ($res->successful()) {
            return redirect('/guru/tahfidz')->with('sukses', 'Penilaian tahfidz berhasil disimpan ke PostgreSQL.');
        }

        $msg = $res->json('message') ?? 'Gagal menyimpan penilaian tahfidz.';
        return back()->withErrors(['error' => $msg]);
    }
}
