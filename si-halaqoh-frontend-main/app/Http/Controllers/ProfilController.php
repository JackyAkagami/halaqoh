<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;

class ProfilController extends Controller
{
    use ResolvesHalaqohContext;

    public function show()
    {
        $profil = $this->loadOwnProfile();

        $dashboard = match ($profil['role']) {
            'GURU' => '/dashboard-guru',
            'KEPALA' => '/dashboard-kepsek',
            default => '/dashboard-admin',
        };

        return view('profil', array_merge($this->getAuthUser(), [
            'profil' => $profil,
            'dashboardUrl' => $dashboard,
        ]));
    }
}
