<?php

namespace App\Support;

/**
 * Label tampilan untuk nilai enum dari backend, supaya view tidak
 * menampilkan kode mentah seperti TANPA_KETERANGAN atau IQRA_1.
 */
final class Labels
{
    public const ATTENDANCE_STATUSES = ['HADIR', 'IZIN', 'SAKIT', 'TANPA_KETERANGAN'];

    public static function attendanceStatus(?string $status): string
    {
        return match ($status) {
            'HADIR' => 'Hadir',
            'IZIN' => 'Izin',
            'SAKIT' => 'Sakit',
            'TANPA_KETERANGAN' => 'Alpa',
            default => '-',
        };
    }

    public static function iqraLevel(?string $level): string
    {
        if ($level === 'AL_QURAN') {
            return "Al-Qur'an";
        }
        if ($level !== null && preg_match('/^IQRA_(\d+)$/', $level, $m)) {
            return 'Iqra ' . $m[1];
        }
        return $level ?: '-';
    }

    public static function iqraStatus(?string $status): string
    {
        return $status === 'COMPLETED' ? 'Tamat / Lulus Jilid' : 'Sedang Berjalan';
    }

    public static function tahfidzStatus(?string $status): string
    {
        return match ($status) {
            'COMPLETED' => 'Mutqin',
            'IN_PROGRESS' => 'Mengulang',
            'NOT_STARTED' => 'Belum Lulus',
            default => '-',
        };
    }

    public static function predikat(int|float $skor): string
    {
        return match (true) {
            $skor >= 92 => 'A',
            $skor >= 83 => 'B',
            $skor >= 75 => 'C',
            default => 'D',
        };
    }
}
