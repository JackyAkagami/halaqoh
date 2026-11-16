<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class GuruController extends Controller
{
    public function index(Request $request)
    {
        $response = ApiService::getTeachers(['limit' => 100]);
        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir. Silakan login kembali.']);
        }

        $items = $response->successful() ? ($response->json('data') ?? []) : [];

        $guru = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (isset($item['id'])) {
                    $guru[$item['id']] = [
                        'id' => $item['id'],
                        'nip' => $item['nip'] ?? '-',
                        'nama' => $item['full_name'] ?? '-',
                        'kontak' => $item['phone'] ?? '-',
                        'is_active' => isset($item['is_active']) ? (bool)$item['is_active'] : true,
                    ];
                }
            }
        }

        $editId = $request->query('edit');

        return view('data-master.guru', array_merge($this->getAuthUser(), [
            'guru' => $guru,
            'editId' => $editId,
            'editData' => $editId && isset($guru[$editId]) ? $guru[$editId] : null,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:180',
            'nip' => 'nullable|string|max:40',
            'kontak' => 'nullable|string|max:30',
        ]);

        $random = rand(1000, 9999);
        $username = 'guru_' . time() . '_' . $random;
        $email = $username . '@halaqoh.local';
        $nip = !empty($data['nip']) ? $data['nip'] : 'NIP-' . time();

        $response = ApiService::createUser([
            'username' => $username,
            'email' => $email,
            'password' => 'guru1234',
            'full_name' => $data['nama'],
            'role' => 'GURU',
            'is_active' => true,
            'teacher' => [
                'nip' => $nip,
                'full_name' => $data['nama'],
                'phone' => $data['kontak'] ?? '',
            ],
        ]);

        if ($response->successful()) {
            return redirect('/data-master/guru')->with('sukses', 'Data guru berhasil ditambahkan ke database PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal menambahkan guru ke server.';
        return redirect('/data-master/guru')->withErrors(['nama' => $msg]);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:180',
            'nip' => 'nullable|string|max:40',
            'kontak' => 'nullable|string|max:30',
        ]);

        $existing = ApiService::getTeacher($id);
        if (!$existing->successful()) {
            return redirect('/data-master/guru')->withErrors(['nama' => 'Data guru tidak ditemukan di server.']);
        }

        $teacherData = $existing->json('data') ?? [];
        $userId = $teacherData['user_id'] ?? null;
        $currentNip = $teacherData['nip'] ?? '';
        $nip = !empty($data['nip']) ? $data['nip'] : ($currentNip ?: 'NIP-' . time());

        $payload = [
            'user_id' => $userId,
            'full_name' => $data['nama'],
            'nip' => $nip,
            'phone' => $data['kontak'] ?? '',
            'is_active' => true,
        ];

        $response = ApiService::updateTeacher($id, $payload);

        if ($response->successful()) {
            // Sinkronkan nama di tabel users juga jika ada user_id
            if ($userId) {
                ApiService::updateUser($userId, [
                    'full_name' => $data['nama'],
                    'role' => 'GURU',
                ]);
            }
            return redirect('/data-master/guru')->with('sukses', 'Data guru berhasil diperbarui di PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal memperbarui guru.';
        $errors = $response->json('errors') ?? [];
        if (!empty($errors)) {
            $firstErr = reset($errors);
            if (is_array($firstErr)) {
                $msg .= ': ' . implode(', ', $firstErr);
            }
        }
        return redirect('/data-master/guru?edit=' . $id)->withErrors(['nama' => $msg]);
    }

    public function destroy($id)
    {
        $response = ApiService::deleteTeacher($id);
        if ($response->successful() || $response->status() === 204) {
            return redirect('/data-master/guru')->with('sukses', 'Data guru berhasil dihapus dari PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal menghapus guru dari database.';
        return redirect('/data-master/guru')->withErrors(['error' => $msg]);
    }
}
