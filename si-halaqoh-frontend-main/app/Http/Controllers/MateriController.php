<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class MateriController extends Controller
{
    public function index(Request $request)
    {
        $response = ApiService::getTahfidzMaterials(['limit' => 100]);

        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir. Silakan login kembali.']);
        }

        $items = $response->successful() ? ($response->json('data') ?? []) : [];

        $materi = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (isset($item['id'])) {
                    $materi[$item['id']] = [
                        'id' => $item['id'],
                        'kode' => $item['code'] ?? '-',
                        'nama' => $item['name'] ?? '-',
                        'surah_number' => $item['surah_number'] ?? 1,
                        'ayat_start' => $item['ayat_start'] ?? null,
                        'ayat_end' => $item['ayat_end'] ?? null,
                        'sequence' => $item['sequence'] ?? 1,
                        'is_active' => isset($item['is_active']) ? (bool)$item['is_active'] : true,
                    ];
                }
            }
        }

        $editId = $request->query('edit');

        return view('data-master.materi', array_merge($this->getAuthUser(), [
            'materi' => $materi,
            'editId' => $editId,
            'editData' => $editId && isset($materi[$editId]) ? $materi[$editId] : null,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:140',
            'kode' => 'nullable|string|max:60',
            'surah_number' => 'required|integer|min:1|max:114',
            'ayat_start' => 'nullable|integer|min:1',
            'ayat_end' => 'nullable|integer|min:1',
            'sequence' => 'nullable|integer|min:0',
        ]);

        $code = !empty($data['kode']) 
            ? strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $data['kode'])) 
            : strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $data['nama']), 0, 15) . '-' . rand(100, 999));

        if (empty($code)) {
            $code = 'MAT-' . rand(1000, 9999);
        }

        $payload = [
            'code' => $code,
            'name' => $data['nama'],
            'surah_number' => (int)$data['surah_number'],
            'sequence' => isset($data['sequence']) && $data['sequence'] !== '' ? (int)$data['sequence'] : 1,
        ];

        if (!empty($data['ayat_start'])) {
            $payload['ayat_start'] = (int)$data['ayat_start'];
        }
        if (!empty($data['ayat_end'])) {
            $payload['ayat_end'] = (int)$data['ayat_end'];
        }

        $response = ApiService::createTahfidzMaterial($payload);

        if ($response->successful()) {
            return redirect('/data-master/materi')->with('sukses', 'Data materi berhasil ditambahkan ke PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal menambahkan materi ke server.';
        return redirect('/data-master/materi')->withErrors(['nama' => $msg]);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:140',
            'kode' => 'nullable|string|max:60',
            'surah_number' => 'required|integer|min:1|max:114',
            'ayat_start' => 'nullable|integer|min:1',
            'ayat_end' => 'nullable|integer|min:1',
            'sequence' => 'nullable|integer|min:0',
        ]);

        $code = !empty($data['kode']) 
            ? strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $data['kode'])) 
            : 'MAT-' . substr(md5($id), 0, 6);

        $payload = [
            'code' => $code,
            'name' => $data['nama'],
            'surah_number' => (int)$data['surah_number'],
            'sequence' => isset($data['sequence']) && $data['sequence'] !== '' ? (int)$data['sequence'] : 1,
        ];

        if (!empty($data['ayat_start'])) {
            $payload['ayat_start'] = (int)$data['ayat_start'];
        }
        if (!empty($data['ayat_end'])) {
            $payload['ayat_end'] = (int)$data['ayat_end'];
        }

        $response = ApiService::updateTahfidzMaterial($id, $payload);

        if ($response->successful()) {
            return redirect('/data-master/materi')->with('sukses', 'Data materi berhasil diperbarui di PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal memperbarui materi.';
        return redirect('/data-master/materi')->withErrors(['nama' => $msg]);
    }

    public function destroy(Request $request, $id)
    {
        $response = ApiService::deleteTahfidzMaterial($id);
        if ($response->successful() || $response->status() === 204) {
            return redirect('/data-master/materi')->with('sukses', 'Data materi berhasil dihapus dari PostgreSQL.');
        }

        $msg = $response->json('message') ?? 'Gagal menghapus materi dari database.';
        return redirect('/data-master/materi')->withErrors(['error' => $msg]);
    }
}
