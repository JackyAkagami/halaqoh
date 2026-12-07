<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $response = ApiService::getUsers(['limit' => 100]);

        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir. Silakan login kembali.']);
        }

        $items = $response->successful() ? ($response->json('data') ?? []) : [];

        $users = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (isset($item['id'])) {
                    $users[$item['id']] = [
                        'id' => $item['id'],
                        'username' => $item['username'] ?? '-',
                        'email' => $item['email'] ?? '-',
                        'full_name' => $item['full_name'] ?? '-',
                        'role' => $item['role'] ?? 'GURU',
                        'is_active' => isset($item['is_active']) ? (bool)$item['is_active'] : true,
                    ];
                }
            }
        }

        $editId = $request->query('edit');
        $editData = null;
        if ($editId && isset($users[$editId])) {
            $editData = $users[$editId];
        }

        // Tentukan role mana yang sudah terisi
        $existingRoles = array_column($users, 'role');
        $isEditing = $editId !== null;
        $availableRoles = [
            'GURU' => 'Guru',
        ];

        // Logika untuk menampilkan role Admin
        if (!in_array('ADMIN', $existingRoles) || ($isEditing && $editData['role'] === 'ADMIN')) {
            $availableRoles['ADMIN'] = 'Admin';
        }

        // Logika untuk menampilkan role Kepala Sekolah
        if (!in_array('KEPALA', $existingRoles) || ($isEditing && $editData['role'] === 'KEPALA')) {
            $availableRoles['KEPALA'] = 'Kepala Sekolah';
        }

        return view('data-master.user', array_merge($this->getAuthUser(), [
            'users' => $users,
            'editId' => $editId,
            'editData' => $editData,
            'availableRoles' => $availableRoles,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:80',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|max:72',
            'full_name' => 'required|string|max:180',
            'role' => 'required|in:ADMIN,GURU,KEPALA',
            'nip' => 'nullable|string|max:40',
            'phone' => 'nullable|string|max:30',
        ]);

        $payload = [
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'full_name' => $data['full_name'],
            'role' => $data['role'],
            'is_active' => true,
        ];

        if ($data['role'] === 'GURU') {
            $payload['teacher'] = [
                'nip' => !empty($data['nip']) ? $data['nip'] : 'NIP-' . time(),
                'full_name' => $data['full_name'],
                'phone' => $data['phone'] ?? '',
            ];
        }

        $response = ApiService::createUser($payload);

        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir.']);
        }

        if ($response->successful()) {
            return redirect('/data-master/user')->with('sukses', 'Pengguna baru berhasil ditambahkan.');
        }

        $msg = $response->json('message') ?? 'Gagal menambahkan user.';
        return redirect('/data-master/user')->withErrors(['username' => $msg])->withInput();
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'username' => 'required|string|max:80',
            'email' => 'required|email|max:255',
            'password' => 'nullable|string|min:8|max:72',
            'full_name' => 'required|string|max:180',
            'role' => 'required|in:ADMIN,GURU,KEPALA',
            'is_active' => 'nullable|boolean',
        ]);

        $payload = [
            'username' => $data['username'],
            'email' => $data['email'],
            'full_name' => $data['full_name'],
            'role' => $data['role'],
            'is_active' => $request->has('is_active') ? (bool)$request->input('is_active') : true,
        ];

        if (!empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $response = ApiService::updateUser($id, $payload);

        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir.']);
        }

        if ($response->successful()) {
            return redirect('/data-master/user')->with('sukses', 'Data pengguna berhasil diperbarui.');
        }

        $msg = $response->json('message') ?? 'Gagal memperbarui user.';
        return redirect('/data-master/user')->withErrors(['username' => $msg])->withInput();
    }

    public function destroy($id)
    {
        $response = ApiService::deleteUser($id);
        if ($response->successful()) {
            return redirect('/data-master/user')->with('sukses', 'Pengguna berhasil dinonaktifkan/dihapus.');
        }

        return redirect('/data-master/user')->withErrors(['username' => 'Gagal menghapus pengguna.']);
    }
}