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
        $initials = $this->initialsOf($userName);

        $roleLower = match ($role) {
            'kepsek' => 'kepala sekolah',
            default => $role,
        };

        return [
            'role' => $role,
            'userName' => $userName,
            'userRoleLabel' => $roleLabel,
            'userRoleLower' => $roleLower,
            'userInitials' => $initials,
        ];
    }

    /** Inisial dari dua kata pertama ("Dimas Pratama" -> DP); satu kata -> dua huruf pertama ("Admin" -> AD). */
    protected function initialsOf(string $name): string
    {
        $words = preg_split('/\s+/u', trim(preg_replace('/[^\p{L}\s]/u', ' ', $name)), -1, PREG_SPLIT_NO_EMPTY);
        if (!$words) {
            return 'U';
        }
        if (count($words) >= 2) {
            return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }
        return mb_strtoupper(mb_substr($words[0], 0, 2));
    }
}
