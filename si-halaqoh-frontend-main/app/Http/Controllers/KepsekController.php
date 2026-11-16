<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class KepsekController extends Controller
{
    public function lihatData(Request $request)
    {
        return view('dashboard.kepsek', $this->baseData() + [
            'ringkasanHalaqoh' => $this->ringkasanPerHalaqoh(),
        ]);
    }

    public function rapor(Request $request)
    {
        return view('kepsek.rapor', $this->baseData() + [
            'santriList' => $this->rekapSantri(),
        ]);
    }

    public function raporDetail(Request $request, $identifier)
    {
        $santri = null;

        // 1. Cari berdasarkan UUID student
        if (preg_match('/^[0-9a-fA-F-]{36}$/', $identifier)) {
            $santri = collect($this->rekapSantri())->firstWhere('id', $identifier);
        }

        // 2. Jika tidak ketemu, cari berdasarkan nama (baik nama utuh atau nama yang di-URL decode)
        if (!$santri) {
            $decodedName = urldecode(str_replace('+', ' ', $identifier));
            $santri = collect($this->rekapSantri())->first(function ($s) use ($identifier, $decodedName) {
                return strcasecmp($s['nama'], $identifier) === 0 || strcasecmp($s['nama'], $decodedName) === 0;
            });
        }

        abort_if(!$santri, 404);

        // Ambil data laporan resmi jika ada student_id
        $reportData = null;
        if (!empty($santri['id'])) {
            $resReport = ApiService::getStudentReport($santri['id']);
            if ($resReport->successful()) {
                $reportData = $resReport->json('data') ?? [];
            }
        }

        return view('kepsek.rapor-detail', $this->baseData() + [
            'santri' => $santri,
            'reportData' => $reportData,
        ]);
    }

    protected function baseData(): array
    {
        return $this->getAuthUser();
    }

    protected function rekapSantri(): array
    {
        $santriResponse = ApiService::getStudents(['limit' => 200]);
        $santriData = $santriResponse->successful() ? ($santriResponse->json('data') ?? []) : [];

        $semuaSantri = [];
        if (!empty($santriData)) {
            foreach ($santriData as $s) {
                $semuaSantri[] = [
                    'id' => $s['id'] ?? '',
                    'nama' => $s['full_name'] ?? '-',
                    'nis' => $s['nis'] ?? '-',
                    'kelas' => 'Santri Aktif',
                    'halaqoh' => 'Halaqoh Utama',
                ];
            }
        } else {
            $semuaSantri = session('data_santri', []);
        }

        $semuaNilai = collect(session('data_nilai', []));
        $semuaAbsensi = collect(session('data_absensi', []));

        return collect($semuaSantri)->map(function ($s) use ($semuaNilai, $semuaAbsensi) {
            $nilaiSantri = $semuaNilai->where('nama', $s['nama']);
            $absensiSantri = $semuaAbsensi->where('nama', $s['nama']);

            $rataRata = $nilaiSantri->count() > 0 ? (int) round($nilaiSantri->avg('nilai')) : null;
            $totalPertemuan = $absensiSantri->count();
            $totalHadir = $absensiSantri->where('status', 'Hadir')->count();

            return [
                'id' => $s['id'],
                'nama' => $s['nama'],
                'nis' => $s['nis'],
                'kelas' => $s['kelas'] ?? 'Santri Aktif',
                'halaqoh' => $s['halaqoh'] ?? 'Halaqoh Utama',
                'rataRata' => $rataRata,
                'predikat' => $rataRata !== null ? $this->predikat($rataRata) : null,
                'totalPertemuan' => $totalPertemuan,
                'totalHadir' => $totalHadir,
                'persenHadir' => $totalPertemuan > 0 ? round(($totalHadir / $totalPertemuan) * 100) : null,
                'riwayatNilai' => $nilaiSantri->values()->all(),
            ];
        })->values()->all();
    }

    protected function ringkasanPerHalaqoh(): array
    {
        $rekap = collect($this->rekapSantri());

        if ($rekap->isEmpty()) {
            return [];
        }

        return $rekap->groupBy('halaqoh')->map(function ($group, $halaqoh) {
            $adaNilai = $group->whereNotNull('rataRata');
            return [
                'halaqoh' => $halaqoh,
                'jumlahSantri' => $group->count(),
                'rataRata' => $adaNilai->count() > 0 ? (int) round($adaNilai->avg('rataRata')) : null,
                'lengkap' => $adaNilai->count() === $group->count() && $group->count() > 0,
            ];
        })->values()->all();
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
