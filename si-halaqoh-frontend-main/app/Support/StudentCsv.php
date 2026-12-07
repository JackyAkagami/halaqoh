<?php

namespace App\Support;

/**
 * Template dan parser CSV untuk import data santri.
 *
 * - Pemisah kolom dideteksi otomatis (; , atau tab) karena Excel berlokal
 *   Indonesia menyimpan CSV dengan titik koma.
 * - Menangani BOM UTF-8 dan file ANSI (Windows-1252) dari Excel lama.
 * - Semua validasi dilakukan di sini, sebelum satu pun data dikirim ke API.
 */
final class StudentCsv
{
    public const MAX_ROWS = 300;

    private const HEADERS = [
        'nis', 'nisn', 'nama', 'jenis_kelamin', 'tempat_lahir',
        'tanggal_lahir', 'alamat', 'nama_orang_tua', 'no_hp_orang_tua', 'kelas',
    ];

    private const ALIASES = [
        'nis' => 'nis',
        'nisn' => 'nisn',
        'nama' => 'nama',
        'nama_lengkap' => 'nama',
        'nama_santri' => 'nama',
        'full_name' => 'nama',
        'jenis_kelamin' => 'gender',
        'gender' => 'gender',
        'jk' => 'gender',
        'tempat_lahir' => 'birth_place',
        'tanggal_lahir' => 'birth_date',
        'tgl_lahir' => 'birth_date',
        'alamat' => 'address',
        'nama_orang_tua' => 'parent_name',
        'nama_ortu' => 'parent_name',
        'nama_wali' => 'parent_name',
        'no_hp_orang_tua' => 'parent_phone',
        'no_hp_ortu' => 'parent_phone',
        'no_hp' => 'parent_phone',
        'telepon_orang_tua' => 'parent_phone',
        'no_telepon' => 'parent_phone',
        'kelas' => 'class_name',
        'nama_kelas' => 'class_name',
        'class' => 'class_name',
    ];

    private const REQUIRED = ['nis' => 'nis', 'nama' => 'nama', 'gender' => 'jenis_kelamin'];

    private const MAX_LENGTH = [
        'nis' => 40, 'nisn' => 40, 'nama' => 180, 'birth_place' => 100,
        'parent_name' => 180, 'parent_phone' => 30, 'class_name' => 100,
    ];

    /** Isi file template: BOM + pemisah titik koma supaya langsung rapi di Excel Indonesia. */
    public static function template(): string
    {
        $rows = [
            self::HEADERS,
            ['2300001', '0012345678', 'CONTOH Santri Satu (hapus baris ini)', 'L', 'Jakarta', '2015-03-12', 'Jl. Contoh No. 1', 'Bapak Contoh', '081234567890', 'Kelas 1 A'],
            ['2300002', '', 'CONTOH Santri Dua (hapus baris ini)', 'P', 'Bekasi', '12/05/2015', '', '', '', ''],
        ];

        $out = "\xEF\xBB\xBF";
        foreach ($rows as $row) {
            $out .= implode(';', array_map(
                fn ($cell) => preg_match('/[;"\r\n]/', $cell) ? '"' . str_replace('"', '""', $cell) . '"' : $cell,
                $row
            )) . "\r\n";
        }
        return $out;
    }

    /**
     * @return array{rows: array<int, array{line:int, payload:array<string,mixed>, class_name?:string}>, errors: string[], fatal: ?string}
     */
    public static function parse(string $content): array
    {
        $result = ['rows' => [], 'errors' => [], 'fatal' => null];

        $content = self::toUtf8($content);
        if (trim($content) === '') {
            $result['fatal'] = 'File kosong.';
            return $result;
        }

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = self::detectDelimiter($firstLine);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $records = [];
        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $records[] = $cells;
        }
        fclose($handle);

        if (count($records) === 0) {
            $result['fatal'] = 'File kosong.';
            return $result;
        }

        // Peta indeks kolom -> nama field
        $map = [];
        foreach ($records[0] as $index => $header) {
            $key = self::normalizeHeader((string) $header);
            if (isset(self::ALIASES[$key]) && !in_array(self::ALIASES[$key], $map, true)) {
                $map[$index] = self::ALIASES[$key];
            }
        }

        $missing = [];
        foreach (self::REQUIRED as $field => $label) {
            if (!in_array($field, $map, true)) {
                $missing[] = $label;
            }
        }
        if ($missing) {
            $result['fatal'] = 'Kolom wajib tidak ditemukan: ' . implode(', ', $missing)
                . '. Gunakan template yang disediakan dan jangan ubah nama kolomnya.';
            return $result;
        }

        $dataRecords = array_slice($records, 1, null, true);
        $nonEmpty = array_filter($dataRecords, fn ($cells) => self::hasContent($cells));
        if (count($nonEmpty) === 0) {
            $result['fatal'] = 'Tidak ada baris data di file. Isi data santri mulai baris ke-2.';
            return $result;
        }
        if (count($nonEmpty) > self::MAX_ROWS) {
            $result['fatal'] = 'Maksimal ' . self::MAX_ROWS . ' santri per import (file berisi ' . count($nonEmpty)
                . ' baris). Pecah menjadi beberapa file.';
            return $result;
        }

        $seenNis = [];
        foreach ($nonEmpty as $index => $cells) {
            $line = $index + 1; // nomor baris seperti di Excel (header = baris 1)

            $values = [];
            foreach ($map as $colIndex => $field) {
                $values[$field] = trim((string) ($cells[$colIndex] ?? ''));
            }
            $values['nis'] = ltrim($values['nis'], "'");
            if (isset($values['nisn'])) {
                $values['nisn'] = ltrim($values['nisn'], "'");
            }

            $problems = self::validateRow($values);

            $nisKey = mb_strtolower($values['nis']);
            if ($values['nis'] !== '' && isset($seenNis[$nisKey])) {
                $problems[] = 'NIS ' . $values['nis'] . ' dobel dengan baris ' . $seenNis[$nisKey];
            } elseif ($values['nis'] !== '') {
                $seenNis[$nisKey] = $line;
            }

            if ($problems) {
                $result['errors'][] = 'Baris ' . $line . ': ' . implode('; ', $problems);
                continue;
            }

            $payload = [
                'nis' => $values['nis'],
                'full_name' => $values['nama'],
                'gender' => self::normalizeGender($values['gender']),
                'is_active' => true,
            ];
            foreach (['nisn', 'birth_place', 'address', 'parent_name', 'parent_phone'] as $field) {
                if (($values[$field] ?? '') !== '') {
                    $payload[$field] = $values[$field];
                }
            }
            if (($values['birth_date'] ?? '') !== '') {
                $payload['birth_date'] = self::normalizeDate($values['birth_date']);
            }

            $rowItem = ['line' => $line, 'payload' => $payload];
            if (($values['class_name'] ?? '') !== '') {
                $rowItem['class_name'] = $values['class_name'];
            }

            $result['rows'][] = $rowItem;
        }

        return $result;
    }

    public static function normalizeGender(string $value): ?string
    {
        $v = strtoupper(trim($value));
        $v = preg_replace('/[\s\-_]+/', '', $v);

        return match ($v) {
            'L', 'LK', 'LAKI', 'LAKILAKI', 'PRIA', 'M', 'MALE' => 'LAKI_LAKI',
            'P', 'PR', 'PEREMPUAN', 'WANITA', 'F', 'FEMALE' => 'PEREMPUAN',
            default => null,
        };
    }

    /** Terima YYYY-MM-DD, YYYY/MM/DD, DD/MM/YYYY, DD-MM-YYYY, DD.MM.YYYY; kembalikan YYYY-MM-DD atau null. */
    public static function normalizeDate(string $value): ?string
    {
        $v = trim($value);
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $v, $m)) {
            [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $v, $m)) {
            [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        if (!checkdate($mo, $d, $y) || $y < 1900 || $y > (int) date('Y')) {
            return null;
        }
        return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }

    /** @return string[] */
    private static function validateRow(array $v): array
    {
        $problems = [];

        if ($v['nis'] === '') {
            $problems[] = 'NIS wajib diisi';
        }
        if ($v['nama'] === '') {
            $problems[] = 'nama wajib diisi';
        }
        if (self::normalizeGender($v['gender']) === null) {
            $problems[] = 'jenis_kelamin harus L atau P';
        }

        foreach (['nis' => 'NIS', 'nisn' => 'NISN'] as $field => $label) {
            if (isset($v[$field]) && preg_match('/^\d+([.,]\d+)?E\+\d+$/i', $v[$field])) {
                $problems[] = $label . ' terbaca sebagai angka ilmiah (' . $v[$field]
                    . '); ubah format kolom menjadi Teks di Excel lalu isi ulang';
            }
        }

        foreach (self::MAX_LENGTH as $field => $max) {
            if (isset($v[$field]) && mb_strlen($v[$field]) > $max) {
                $problems[] = $field . ' maksimal ' . $max . ' karakter';
            }
        }

        if (($v['birth_date'] ?? '') !== '' && self::normalizeDate($v['birth_date']) === null) {
            $problems[] = 'tanggal_lahir "' . $v['birth_date'] . '" tidak valid (pakai YYYY-MM-DD atau DD/MM/YYYY)';
        }

        return $problems;
    }

    private static function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
        $header = preg_replace('/\(.*?\)/', '', $header);
        $header = strtolower(trim($header));
        return trim(preg_replace('/[^a-z0-9]+/', '_', $header), '_');
    }

    private static function hasContent(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return true;
            }
        }
        return false;
    }

    private static function detectDelimiter(string $line): string
    {
        $best = ';';
        $max = -1;
        foreach ([';', ',', "\t"] as $candidate) {
            $count = substr_count($line, $candidate);
            if ($count > $max) {
                $max = $count;
                $best = $candidate;
            }
        }
        return $best;
    }

    private static function toUtf8(string $content): string
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        return $content;
    }
}