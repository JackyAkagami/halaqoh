<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class NilaiController extends Controller
{
    public function index(Request $request)
    {
        $santriPerHalaqoh = [];
        $halaqohSaya = [];

        // 1. Ambil kelompok halaqoh guru yang sedang login
        $resHalaqoh = ApiService::getHalaqoh(['limit' => 50]);
        $groups = $resHalaqoh->successful() ? ($resHalaqoh->json('data') ?? []) : [];

        foreach ($groups as $g) {
            $gId = $g['id'];
            $gName = $g['name'];
            $halaqohSaya[] = $gName;
            $santriPerHalaqoh[$gName] = [];

            // Ambil anggota santri dari PostgreSQL
            $resMembers = ApiService::getHalaqohMembers($gId, ['limit' => 100]);
            if ($resMembers->successful()) {
                foreach ($resMembers->json('data') ?? [] as $m) {
                    $st = $m['student'] ?? [];
                    if (!empty($st['id'])) {
                        $santriPerHalaqoh[$gName][] = [
                            'id' => $st['id'],
                            'nama' => $st['full_name'] ?? '-',
                            'nis' => $st['nis'] ?? '-',
                            'kelas' => 'Santri Binaan',
                            'halaqoh_id' => $gId,
                        ];
                    }
                }
            }
        }

        // Ambil riwayat penilaian dari PostgreSQL
        $resAssessments = ApiService::getAssessments(['limit' => 50]);
        $riwayatRaw = $resAssessments->successful() ? ($resAssessments->json('data') ?? []) : [];
        $riwayat = [];
        foreach ($riwayatRaw as $item) {
            $score = (int)($item['score'] ?? 0);
            $riwayat[] = [
                'tanggal' => $item['assessed_at'] ?? '-',
                'nama' => $item['student']['full_name'] ?? 'Santri',
                'nilai' => $score,
                'predikat' => $this->predikat($score),
            ];
        }

        return view('guru.nilai', array_merge($this->getAuthUser(), [
            'halaqohSaya' => $halaqohSaya,
            'santriPerHalaqoh' => $santriPerHalaqoh,
            'riwayat' => $riwayat,
        ]));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nilai' => 'required|array',
            'nilai.*' => 'nullable|integer|min:0|max:100',
        ]);

        // Cari kategori penilaian default (misal Tahsin atau pertama yang aktif)
        $resCat = ApiService::getAssessmentCategories(['limit' => 10]);
        $categories = $resCat->successful() ? ($resCat->json('data') ?? []) : [];
        $categoryId = !empty($categories[0]['id']) ? $categories[0]['id'] : null;

        // Ambil halaqoh guru
        $resHalaqoh = ApiService::getHalaqoh(['limit' => 50]);
        $groups = $resHalaqoh->successful() ? ($resHalaqoh->json('data') ?? []) : [];

        $studentMap = [];
        foreach ($groups as $g) {
            $resMembers = ApiService::getHalaqohMembers($g['id'], ['limit' => 100]);
            if ($resMembers->successful()) {
                foreach ($resMembers->json('data') ?? [] as $m) {
                    $st = $m['student'] ?? [];
                    if (!empty($st['full_name'])) {
                        $studentMap[$st['full_name']] = [
                            'student_id' => $st['id'],
                            'halaqoh_id' => $g['id'],
                        ];
                    }
                }
            }
        }

        $items = [];
        $today = date('Y-m-d');

        foreach ($request->input('nilai') as $nama => $skor) {
            if ($skor === null || $skor === '') continue;

            if (isset($studentMap[$nama]) && $categoryId) {
                $items[] = [
                    'student_id' => $studentMap[$nama]['student_id'],
                    'halaqoh_group_id' => $studentMap[$nama]['halaqoh_id'],
                    'assessment_category_id' => $categoryId,
                    'score' => (float)$skor,
                    'note' => 'Penilaian rutin',
                    'assessed_at' => $today,
                ];
            }
        }

        if (!empty($items)) {
            ApiService::createAssessmentBulk($items);
        }

        return redirect('/guru/nilai')->with('sukses', 'Penilaian santri berhasil disimpan ke database PostgreSQL.');
    }

    protected function predikat(int $skor): string
    {
        return match(true) {
            $skor >= 92 => 'A',
            $skor >= 83 => 'B',
            $skor >= 75 => 'C',
            default => 'D',
        };
    }
}
