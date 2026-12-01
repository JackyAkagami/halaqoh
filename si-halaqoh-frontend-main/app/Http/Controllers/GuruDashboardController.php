<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;

class GuruDashboardController extends Controller
{
    use ResolvesHalaqohContext;

    public function index()
    {
        // Kelompok yang diampu guru ini pada periode berjalan (backend sudah membatasi per guru).
        $groups = $this->visibleGroups();

        $halaqohSaya = [];
        $kelompokSaya = [];
        $totalSantriBimbingan = 0;

        foreach ($groups as $g) {
            $halaqohSaya[] = $g['name'] . (!empty($g['description']) ? ' · ' . $g['description'] : '');

            $members = $this->membersOf($g['id']);
            $progress = $members ? $this->progressByStudent($g['id']) : [];
            $totalSantriBimbingan += count($members);

            $santri = [];
            foreach ($members as $m) {
                $m['iqra'] = $progress[$m['student_id']]['iqra'] ?? null;
                $m['tahfidz'] = $progress[$m['student_id']]['tahfidz'] ?? null;
                $santri[] = $m;
            }

            $kelompokSaya[] = [
                'id' => $g['id'],
                'nama' => $g['name'],
                'deskripsi' => $g['description'] ?? '',
                'santri' => $santri,
            ];
        }

        return view('dashboard.guru', array_merge($this->getAuthUser(), [
            'halaqohSaya' => $halaqohSaya,
            'totalSantriBimbingan' => $totalSantriBimbingan,
            'totalKelompok' => count($groups),
            'kelompokSaya' => $kelompokSaya,
            'profilGuru' => $this->loadOwnProfile($groups),
        ]));
    }
}
