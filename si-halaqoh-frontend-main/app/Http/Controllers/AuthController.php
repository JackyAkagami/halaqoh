<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginIdentifier = trim($credentials['username']);

        // Jika input berupa email, cari username akun terlebih dahulu
        if (filter_var($loginIdentifier, FILTER_VALIDATE_EMAIL)) {
            $resUser = ApiService::getUsers(['limit' => 100]);
            if ($resUser->successful()) {
                foreach ($resUser->json('data') ?? [] as $u) {
                    if (strcasecmp($u['email'] ?? '', $loginIdentifier) === 0 && !empty($u['username'])) {
                        $loginIdentifier = $u['username'];
                        break;
                    }
                }
            }
        }

        $response = ApiService::login($loginIdentifier, $credentials['password']);

        if ($response->successful()) {
            $body = $response->json();
            $data = $body['data'] ?? [];
            $token = $data['access_token'] ?? null;
            $user = $data['user'] ?? [];

            Session::put('api_token', $token);
            Session::put('user', $user);

            $role = strtoupper($user['role'] ?? '');

            if ($role === 'ADMIN') {
                return redirect('/dashboard-admin');
            } elseif ($role === 'GURU') {
                return redirect('/dashboard-guru');
            } elseif ($role === 'KEPALA') {
                return redirect('/dashboard-kepsek');
            }

            return redirect('/dashboard-admin');
        }

        $errorMsg = $response->json('message') ?? 'Username atau kata sandi salah.';
        return back()->withErrors(['login' => $errorMsg])->withInput();
    }

    public function quickLogin($role)
    {
        $role = strtolower($role);
        $credentials = match ($role) {
            'admin' => ['username' => 'admin', 'password' => 'admin1234'],
            'guru' => ['username' => 'guru1', 'password' => 'guru1234'],
            'kepsek', 'kepala' => ['username' => 'kepala', 'password' => 'kepala1234'],
            default => null,
        };

        if (!$credentials) {
            return redirect('/login')->withErrors(['login' => 'Peran tidak dikenali.']);
        }

        $response = ApiService::login($credentials['username'], $credentials['password']);

        if ($response->successful()) {
            $body = $response->json();
            $data = $body['data'] ?? [];
            $token = $data['access_token'] ?? null;
            $user = $data['user'] ?? [];

            Session::put('api_token', $token);
            Session::put('user', $user);

            $userRole = strtoupper($user['role'] ?? '');
            if ($userRole === 'ADMIN') {
                return redirect('/dashboard-admin');
            } elseif ($userRole === 'GURU') {
                return redirect('/dashboard-guru');
            } elseif ($userRole === 'KEPALA') {
                return redirect('/dashboard-kepsek');
            }

            return redirect('/dashboard-admin');
        }

        $errorMsg = $response->json('message') ?? 'Gagal login ke server API Backend. Pastikan backend Go sedang berjalan.';
        return redirect('/login')->withErrors(['login' => $errorMsg]);
    }

    public function logout()
    {
        Session::forget(['api_token', 'user']);
        return redirect('/login');
    }
}
