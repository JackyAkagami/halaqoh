<?php

namespace App\Support;

/**
 * Guru penguji per halaqoh. Backend belum punya kolom khusus untuk penguji, jadi Admin menetapkannya
 * di Data Halaqoh dan disimpan sebagai satu baris penanda di akhir deskripsi halaqoh:
 *
 *   [penguji:<uuid guru>|<nama guru>]
 *
 * Penanda ini disaring keluar dari deskripsi di semua tampilan (lihat terapkan()), dan terkirim ulang
 * apa adanya saat halaqoh dinonaktifkan/diaktifkan.
 */
final class PengujiHalaqoh
{
    private const POLA = '/\R?[ \t]*\[penguji:([0-9a-fA-F-]{36})\|([^\]\r\n]*)\][ \t]*$/u';

    /** @return array{materi: string, id: ?string, nama: ?string} */
    public static function pisah(?string $deskripsi): array
    {
        $deskripsi = (string) $deskripsi;
        if (preg_match(self::POLA, $deskripsi, $m)) {
            return [
                'materi' => rtrim((string) preg_replace(self::POLA, '', $deskripsi)),
                'id' => $m[1],
                'nama' => trim($m[2]) !== '' ? trim($m[2]) : null,
            ];
        }

        return ['materi' => $deskripsi, 'id' => null, 'nama' => null];
    }

    /** Deskripsi + penanda penguji, siap dikirim ke backend. Tanpa penguji, deskripsi dikirim apa adanya. */
    public static function gabung(?string $materi, ?string $id, ?string $nama): string
    {
        $materi = rtrim((string) $materi);
        $nama = trim(str_replace([']', "\r", "\n"], ' ', (string) $nama));
        if (!$id || $nama === '') {
            return $materi;
        }

        $tanda = '[penguji:' . $id . '|' . $nama . ']';

        return $materi === '' ? $tanda : $materi . "\n" . $tanda;
    }

    /**
     * Bersihkan description sebuah halaqoh dari penanda, lalu tambahkan penguji_id dan penguji_nama.
     *
     * @param array<string, mixed> $grup
     * @return array<string, mixed>
     */
    public static function terapkan(array $grup): array
    {
        $p = self::pisah($grup['description'] ?? '');
        $grup['description'] = $p['materi'];
        $grup['penguji_id'] = $p['id'];
        $grup['penguji_nama'] = $p['nama'];

        return $grup;
    }
}
