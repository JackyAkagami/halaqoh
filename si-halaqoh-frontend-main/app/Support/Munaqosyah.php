<?php

namespace App\Support;

/**
 * Aturan rapor "Hasil Ujian Kenaikan Level Halaqoh (Munaqosyah)".
 *
 * Semua angka yang masih menunggu konfirmasi sekolah (bobot, batas predikat, kota cetak)
 * hanya ditulis di file ini, supaya mengubahnya cukup di satu tempat.
 */
final class Munaqosyah
{
    public const JUDUL = 'HASIL UJIAN KENAIKAN LEVEL HALAQOH (MUNAQOSYAH)';

    /** Kota pada baris tanda tangan: "Jakarta, [tanggal cetak]". */
    public const KOTA_CETAK = 'Jakarta';

    /**
     * Aspek penilaian, urut sesuai form. Kuncinya KODE kategori (assessment_categories.code),
     * bukan nama teks, sehingga mengganti nama tampilan di database tidak merusak bobot.
     * Kategori lain (misal TAHSIN_BACAAN_TERAKHIR) tidak ada di sini, jadi tidak ikut Jumlah Nilai.
     * Nilai tiap aspek 0-100; bobot dalam persen dan harus berjumlah 100.
     */
    public const ASPEK = [
        'TAHSIN_KETEPATAN' => ['label' => 'Ketepatan bacaan', 'bobot' => 30],
        'TAHSIN_MAKHORIJUL' => ['label' => 'Makhraj huruf', 'bobot' => 20],
        'TAHSIN_KELANCARAN' => ['label' => 'Kelancaran dan kefasihan', 'bobot' => 20],
        'TAHSIN_TAJWID' => ['label' => 'Penerapan tajwid/panjang-pendek', 'bobot' => 20],
        'TAHSIN_ADAB' => ['label' => 'Adab dan kesiapan membaca', 'bobot' => 10],
    ];

    /** Batas bawah (termasuk) tiap rentang. Menunggu konfirmasi sekolah. */
    public const BATAS_SANGAT_BAIK = 90;
    public const BATAS_BAIK = 80;
    public const BATAS_CUKUP = 75;

    /**
     * Tabel Rentang | Predikat | Keputusan. Teks rentang dibentuk dari batas di atas.
     *
     * @return array<int, array{rentang:string, predikat:string, keputusan:string}>
     */
    public static function keputusan(): array
    {
        $a = self::BATAS_SANGAT_BAIK;
        $b = self::BATAS_BAIK;
        $c = self::BATAS_CUKUP;

        return [
            ['rentang' => $a . '-100', 'predikat' => 'Sangat Baik', 'keputusan' => 'Lulus; direkomendasikan naik tingkat.'],
            ['rentang' => $b . '-' . ($a - 1), 'predikat' => 'Baik', 'keputusan' => 'Lulus; naik tingkat dengan penguatan bila diperlukan.'],
            ['rentang' => $c . '-' . ($b - 1), 'predikat' => 'Cukup', 'keputusan' => 'Lulus; naik tingkat dengan catatan pembinaan.'],
            ['rentang' => 'Di bawah ' . $c, 'predikat' => 'Perlu Bimbingan', 'keputusan' => 'Belum lulus; mengikuti pembinaan dan munaqosyah ulang.'],
        ];
    }

    /** Indeks baris pada keputusan() yang sesuai dengan Jumlah Nilai. */
    public static function indeksKeputusan(float $jumlah): int
    {
        return match (true) {
            $jumlah >= self::BATAS_SANGAT_BAIK => 0,
            $jumlah >= self::BATAS_BAIK => 1,
            $jumlah >= self::BATAS_CUKUP => 2,
            default => 3,
        };
    }

    /**
     * Jumlah Nilai = jumlah dari (nilai x bobot / 100). Null bila ada aspek yang belum bernilai,
     * karena jumlah yang tidak lengkap bisa menyesatkan keputusan.
     *
     * @param  array<string, float|int|null>  $nilaiPerKode  kode kategori => nilai (0-100)
     */
    public static function jumlahNilai(array $nilaiPerKode): ?float
    {
        $total = 0.0;
        foreach (self::ASPEK as $kode => $aspek) {
            $nilai = $nilaiPerKode[$kode] ?? null;
            if ($nilai === null) {
                return null;
            }
            $total += $nilai * $aspek['bobot'] / 100;
        }
        return round($total, 2);
    }

    /** Skor mentah -> skala 0-100, supaya kategori yang nilai maksimalnya bukan 100 tetap benar. */
    public static function keSkala100(float $skor, float $maks): float
    {
        return $maks > 0 ? $skor / $maks * 100 : $skor;
    }

    /** 86.5 -> "86,5"; 90.0 -> "90" (koma desimal gaya Indonesia). */
    public static function angka(float $n): string
    {
        $n = round($n, 2);
        if ($n == floor($n)) {
            return (string) (int) $n;
        }
        return rtrim(number_format($n, 2, ',', ''), '0');
    }

    /**
     * Backend belum punya kolom khusus untuk guru penguji (teacher_id pada penilaian selalu guru yang
     * menginput), jadi nama penguji disimpan pada catatan penilaian dengan format tetap ini.
     */
    public const AWALAN_PENGUJI = 'Penguji: ';

    public static function catatanPenguji(string $nama): string
    {
        return self::AWALAN_PENGUJI . trim($nama);
    }

    /** "Penguji: Ustadz Ahmad" -> "Ustadz Ahmad"; catatan lain (misal "Penilaian rutin") -> null. */
    public static function pengujiDariCatatan(?string $catatan): ?string
    {
        if ($catatan !== null && preg_match('/^Penguji:\s*(.+)$/u', trim($catatan), $m)) {
            $nama = trim($m[1]);
            return $nama !== '' ? $nama : null;
        }
        return null;
    }

    private const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** "2026-11-29" (atau "2026-11-29T00:00:00Z") -> "29 November 2026"; null bila tidak valid. */
    public static function tanggal(?string $ymd): ?string
    {
        if (!$ymd || !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $ymd, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return (int) $m[3] . ' ' . self::BULAN[(int) $m[2]] . ' ' . $m[1];
    }
}
