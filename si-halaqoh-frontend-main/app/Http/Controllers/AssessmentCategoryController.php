<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;
use App\Services\ApiService;
use App\Support\Munaqosyah;
use Illuminate\Http\Request;

/**
 * Admin: kelola jenis penilaian (kategori). Lima aspek rapor Munaqosyah (Munaqosyah::ASPEK)
 * dicocokkan lewat KODE, jadi kodenya tidak boleh diubah atau dihapus. Tombol "Sinkronkan Aspek Rapor"
 * membuat aspek yang belum ada dan menyamakan nama serta urutannya, tanpa SQL atau perubahan backend.
 */
class AssessmentCategoryController extends Controller
{
    use ResolvesHalaqohContext;

    private const BASE = '/data-master/jenis-penilaian';

    /** @return array<string, array<string, mixed>> */
    private function semuaKategori(): array
    {
        $out = [];
        foreach ($this->fetchAll(fn ($p) => ApiService::getAssessmentCategories($p)) as $c) {
            if (empty($c['id'])) {
                continue;
            }
            $out[$c['id']] = [
                'id' => $c['id'],
                'kode' => $c['code'] ?? '-',
                'nama' => $c['name'] ?? '-',
                'type' => $c['type'] ?? 'TAHSIN',
                'description' => $c['description'] ?? '',
                'min_score' => (float) ($c['min_score'] ?? 0),
                'max_score' => (float) ($c['max_score'] ?? 100),
                'sequence' => (int) ($c['sequence'] ?? 0),
                'is_active' => (bool) ($c['is_active'] ?? true),
            ];
        }

        uasort($out, fn ($a, $b) => [$a['type'], $a['sequence'], $a['nama']] <=> [$b['type'], $b['sequence'], $b['nama']]);

        return $out;
    }

    public function index(Request $request)
    {
        $kategori = $this->semuaKategori();
        $editId = $request->query('edit');

        $perKode = [];
        foreach ($kategori as $k) {
            $perKode[$k['kode']] = $k;
        }

        $hilang = [];
        $perluSinkron = false;
        $urut = 0;
        foreach (Munaqosyah::ASPEK as $kode => $aspek) {
            $urut++;
            if (!isset($perKode[$kode])) {
                $hilang[] = $aspek['label'];
                $perluSinkron = true;
            } elseif ($this->perluDisamakan($perKode[$kode], $aspek['label'], $urut)) {
                $perluSinkron = true;
            }
        }

        return view('data-master.jenis-penilaian', array_merge($this->getAuthUser(), [
            'kategori' => $kategori,
            'editId' => $editId,
            'editData' => $editId && isset($kategori[$editId]) ? $kategori[$editId] : null,
            'aspek' => Munaqosyah::ASPEK,
            'aspekHilang' => $hilang,
            'perluSinkron' => $perluSinkron,
        ]));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $response = ApiService::createAssessmentCategory([
            'code' => $data['kode'],
            'name' => $data['nama'],
            'type' => 'TAHSIN',
            'min_score' => 0,
            'max_score' => (float) $data['max_score'],
            'sequence' => isset($data['sequence']) && $data['sequence'] !== null ? (int) $data['sequence'] : count($this->semuaKategori()) + 1,
            'is_active' => true,
        ]);

        if ($response->status() === 401) {
            return $this->sesiBerakhir();
        }
        if ($response->successful()) {
            return redirect(self::BASE)->with('sukses', 'Jenis penilaian berhasil ditambahkan.');
        }

        return redirect(self::BASE)->withInput()->withErrors(['kode' => $this->pesan($response, 'Gagal menambahkan jenis penilaian. Pastikan kode belum dipakai.')]);
    }

    public function update(Request $request, string $id)
    {
        $data = $this->validasi($request);

        $lama = $this->semuaKategori()[$id] ?? null;
        if (!$lama) {
            return redirect(self::BASE)->withErrors(['error' => 'Jenis penilaian tidak ditemukan.']);
        }

        // Kode lima aspek rapor dikunci supaya pencocokan dengan rapor tidak putus.
        $kode = isset(Munaqosyah::ASPEK[$lama['kode']]) ? $lama['kode'] : $data['kode'];

        $response = ApiService::updateAssessmentCategory($id, [
            'code' => $kode,
            'name' => $data['nama'],
            'type' => $lama['type'],
            'description' => $lama['description'],
            'min_score' => $lama['min_score'],
            'max_score' => (float) $data['max_score'],
            'sequence' => isset($data['sequence']) && $data['sequence'] !== null ? (int) $data['sequence'] : $lama['sequence'],
            'is_active' => $lama['is_active'],
        ]);

        if ($response->status() === 401) {
            return $this->sesiBerakhir();
        }
        if ($response->successful()) {
            return redirect(self::BASE)->with('sukses', 'Jenis penilaian berhasil diperbarui.');
        }

        return redirect(self::BASE . '?edit=' . $id)->withInput()->withErrors(['kode' => $this->pesan($response, 'Gagal memperbarui jenis penilaian.')]);
    }

    public function destroy(string $id)
    {
        $lama = $this->semuaKategori()[$id] ?? null;
        if ($lama && isset(Munaqosyah::ASPEK[$lama['kode']])) {
            return redirect(self::BASE)->withErrors(['error' => 'Aspek ini dipakai pada rapor Munaqosyah dan tidak boleh dihapus.']);
        }

        $response = ApiService::deleteAssessmentCategory($id);
        if ($response->status() === 401) {
            return $this->sesiBerakhir();
        }
        if ($response->successful() || $response->status() === 204) {
            return redirect(self::BASE)->with('sukses', 'Jenis penilaian berhasil dihapus.');
        }

        return redirect(self::BASE)->withErrors(['error' => $this->pesan($response, 'Gagal menghapus. Jenis penilaian yang sudah dipakai pada nilai tidak bisa dihapus.')]);
    }

    /** Buat aspek rapor yang belum ada dan samakan nama + urutan yang sudah ada. */
    public function sinkronAspek()
    {
        $perKode = [];
        foreach ($this->semuaKategori() as $k) {
            $perKode[$k['kode']] = $k;
        }

        $dibuat = 0;
        $diperbarui = 0;
        $gagal = [];
        $urut = 0;

        foreach (Munaqosyah::ASPEK as $kode => $aspek) {
            $urut++;
            $ada = $perKode[$kode] ?? null;

            if ($ada === null) {
                $response = ApiService::createAssessmentCategory([
                    'code' => $kode,
                    'name' => $aspek['label'],
                    'type' => 'TAHSIN',
                    'min_score' => 0,
                    'max_score' => 100,
                    'sequence' => $urut,
                    'is_active' => true,
                ]);
                if ($response->status() === 401) {
                    return $this->sesiBerakhir();
                }
                if ($response->successful()) {
                    $dibuat++;
                } else {
                    $gagal[] = $aspek['label'] . ': ' . $this->pesan($response, 'gagal dibuat');
                }
            } elseif ($this->perluDisamakan($ada, $aspek['label'], $urut)) {
                $response = ApiService::updateAssessmentCategory($ada['id'], [
                    'code' => $kode,
                    'name' => $aspek['label'],
                    'type' => 'TAHSIN',
                    'description' => $ada['description'],
                    'min_score' => $ada['min_score'],
                    'max_score' => $ada['max_score'],
                    'sequence' => $urut,
                    'is_active' => true,
                ]);
                if ($response->status() === 401) {
                    return $this->sesiBerakhir();
                }
                if ($response->successful()) {
                    $diperbarui++;
                } else {
                    $gagal[] = $aspek['label'] . ': ' . $this->pesan($response, 'gagal diperbarui');
                }
            }
        }

        if ($gagal) {
            return redirect(self::BASE)->withErrors(['error' => 'Sebagian aspek gagal disinkronkan. ' . implode('; ', $gagal)]);
        }

        $pesan = ($dibuat + $diperbarui) === 0
            ? 'Kelima aspek rapor sudah sinkron.'
            : "Aspek rapor disinkronkan: {$dibuat} dibuat, {$diperbarui} diperbarui.";

        return redirect(self::BASE)->with('sukses', $pesan);
    }

    /** @param array<string, mixed> $k */
    private function perluDisamakan(array $k, string $label, int $urut): bool
    {
        return $k['nama'] !== $label || $k['sequence'] !== $urut || !$k['is_active'] || $k['type'] !== 'TAHSIN';
    }

    private function validasi(Request $request): array
    {
        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode')))]);

        return $request->validate([
            'nama' => 'required|string|max:140',
            'kode' => ['required', 'string', 'max:60', 'regex:/^[A-Z0-9_]+$/'],
            'max_score' => 'required|numeric|min:1|max:100',
            'sequence' => 'nullable|integer|min:0',
        ], [
            'kode.regex' => 'Kode hanya boleh huruf besar, angka, dan garis bawah (contoh: TAHSIN_ADAB).',
        ]);
    }

    private function pesan($response, string $default): string
    {
        return $response->json('message') ?? $default;
    }

    private function sesiBerakhir()
    {
        session()->forget(['api_token', 'user']);

        return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir. Silakan login kembali.']);
    }
}
