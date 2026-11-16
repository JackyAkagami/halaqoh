<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $roleRaw = strtoupper(session('user.role', ''));
        if ($roleRaw === 'GURU') {
            return redirect('/dashboard-guru');
        } elseif ($roleRaw === 'KEPALA') {
            return redirect('/dashboard-kepsek');
        }

        $resSantri = ApiService::getStudents(['limit' => 1]);
        $totalSantri = $resSantri->successful() ? ($resSantri->json('meta.total') ?? 0) : 0;

        $resGuru = ApiService::getTeachers(['limit' => 1]);
        $totalGuru = $resGuru->successful() ? ($resGuru->json('meta.total') ?? 0) : 0;

        $resKelas = ApiService::getClasses(['limit' => 1]);
        $totalKelas = $resKelas->successful() ? ($resKelas->json('meta.total') ?? 0) : 0;

        $resHalaqoh = ApiService::getHalaqoh(['limit' => 1]);
        $totalHalaqoh = $resHalaqoh->successful() ? ($resHalaqoh->json('meta.total') ?? 0) : 0;

        $resUsers = ApiService::getUsers(['limit' => 1]);
        $totalUsers = $resUsers->successful() ? ($resUsers->json('meta.total') ?? 0) : 0;

        $resAttendance = ApiService::getAttendance(['limit' => 1]);
        $totalAttendance = $resAttendance->successful() ? ($resAttendance->json('meta.total') ?? 0) : 0;

        return view('dashboard.admin', array_merge($this->getAuthUser(), [
            'stats' => [
                'santri' => $totalSantri,
                'guru' => $totalGuru,
                'kelas' => $totalKelas,
                'halaqoh' => $totalHalaqoh,
                'users' => $totalUsers,
                'attendance' => $totalAttendance,
            ],
        ]));
    }
}
