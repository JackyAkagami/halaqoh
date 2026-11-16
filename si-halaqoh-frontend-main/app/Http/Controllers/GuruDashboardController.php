<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class GuruDashboardController extends Controller
{
    public function index()
    {
        $userName = session('user.full_name', 'Ust. Guru');
        
        // Ambil halaqoh yang dibimbing oleh guru ini
        $resHalaqoh = ApiService::getHalaqoh(['limit' => 50]);
        $groups = $resHalaqoh->successful() ? ($resHalaqoh->json('data') ?? []) : [];

        $halaqohSaya = [];
        $totalSantriBimbingan = 0;

        foreach ($groups as $g) {
            $halaqohSaya[] = $g['name'] . (!empty($g['description']) ? ' · ' . $g['description'] : '');
            // Hitung anggota
            $resMembers = ApiService::getHalaqohMembers($g['id'], ['limit' => 100]);
            if ($resMembers->successful()) {
                $totalSantriBimbingan += count($resMembers->json('data') ?? []);
            }
        }

        return view('dashboard.guru', array_merge($this->getAuthUser(), [
            'halaqohSaya' => $halaqohSaya,
            'totalSantriBimbingan' => $totalSantriBimbingan,
            'totalKelompok' => count($groups),
        ]));
    }
}
