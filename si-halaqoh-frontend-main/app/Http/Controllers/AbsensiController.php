<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class AbsensiController extends Controller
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

        // Ambil riwayat absensi dari PostgreSQL
        $resAttendance = ApiService::getAttendance(['limit' => 50]);
        $riwayatRaw = $resAttendance->successful() ? ($resAttendance->json('data') ?? []) : [];
        $riwayat = [];
        foreach ($riwayatRaw as $item) {
            $riwayat[] = [
                'tanggal' => $item['attendance_date'] ?? '-',
                'nama' => $item['student']['full_name'] ?? 'Santri',
                'status' => ($item['status'] ?? '') === 'HADIR' ? 'Hadir' : 'Tidak Hadir',
            ];
        }

        return view('guru.absensi', array_merge($this->getAuthUser(), [
            'halaqohSaya' => $halaqohSaya,
            'santriPerHalaqoh' => $santriPerHalaqoh,
            'riwayat' => $riwayat,
        ]));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'santri' => 'required|array',
        ]);

        $hadir = $request->input('hadir', []);
        $items = [];

        // Ambil halaqoh guru
        $resHalaqoh = ApiService::getHalaqoh(['limit' => 50]);
        $groups = $resHalaqoh->successful() ? ($resHalaqoh->json('data') ?? []) : [];

        // Buat mapping nama santri ke student_id & halaqoh_id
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

        foreach ($request->input('santri') as $nama) {
            if (isset($studentMap[$nama])) {
                $isHadir = in_array($nama, $hadir);
                $items[] = [
                    'student_id' => $studentMap[$nama]['student_id'],
                    'halaqoh_group_id' => $studentMap[$nama]['halaqoh_id'],
                    'attendance_date' => $request->tanggal,
                    'status' => $isHadir ? 'HADIR' : 'TANPA_KETERANGAN',
                    'note' => $isHadir ? 'Hadir tepat waktu' : '',
                ];
            }
        }

        if (!empty($items)) {
            ApiService::createAttendanceBulk($items);
        }

        return redirect('/guru/absensi')->with('sukses', 'Absensi berhasil disimpan ke database PostgreSQL.');
    }
}
