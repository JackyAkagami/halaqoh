<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class IqraProgressController extends Controller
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
        $resIqra = ApiService::getIqraProgress(['limit' => 100]);
        $records = $resIqra->successful() ? ($resIqra->json('data') ?? []) : [];

        return view('guru.iqra', array_merge($this->getAuthUser(), [
            'students' => $students,
            'records' => $records,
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

        $payload = [
            'student_id' => $data['student_id'],
            'halaqoh_group_id' => $data['halaqoh_group_id'],
            'iqra_level' => $data['iqra_level'],
            'start_date' => $data['start_date'],
            'last_page' => (int)$data['last_page'],
            'status' => $data['status'],
            'note' => $data['note'] ?? '',
        ];

        if ($data['status'] === 'COMPLETED') {
            $payload['completion_date'] = date('Y-m-d');
        }

        $res = ApiService::createIqraProgress($payload);

        if ($res->successful()) {
            return redirect('/guru/iqra')->with('sukses', 'Progres Iqra santri berhasil dicatat ke PostgreSQL.');
        }

        $msg = $res->json('message') ?? 'Gagal mencatat progres Iqra.';
        return back()->withErrors(['error' => $msg]);
    }
}
