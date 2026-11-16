<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    protected function getAuthUser(): array
    {
        $roleRaw = strtoupper(session('user.role', 'ADMIN'));
        $role = match ($roleRaw) {
            'GURU' => 'guru',
            'KEPALA' => 'kepsek',
            default => 'admin',
        };

        $roleLabel = match ($role) {
            'guru' => 'Guru Halaqoh',
            'kepsek' => 'Kepala Sekolah',
            default => 'Admin / Tata Usaha',
        };

        $userName = session('user.full_name', 'Pengguna');
        $initials = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $userName) ?: 'U', 0, 2));

        return [
            'role' => $role,
            'userName' => $userName,
            'userRoleLabel' => $roleLabel,
            'userInitials' => $initials,
        ];
    }
}
