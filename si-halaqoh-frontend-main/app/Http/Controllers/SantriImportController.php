<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;
use App\Services\ApiService;
use App\Support\StudentCsv;
use Illuminate\Http\Request;

class SantriImportController extends Controller
{
    use ResolvesHalaqohContext;

    public function template()
    {
        return response(StudentCsv::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-santri.csv"',
        ]);
    }

    /**
     * @return array<string, array{id:string, name:string, academic_year_id:string, academic_year_name:string}>
     */
    private function buildClassLookup(): array
    {
        $classesRes = ApiService::getClasses(['limit' => 100]);
        $classItems = $classesRes->successful() ? ($classesRes->json('data') ?? []) : [];

        $yearsRes = ApiService::getAcademicYears(['limit' => 100]);
        $yearItems = $yearsRes->successful() ? ($yearsRes->json('data') ?? []) : [];
        $yearMap = [];
        if (is_array($yearItems)) {
            foreach ($yearItems as $y) {
                if (!empty($y['id'])) {
                    $yearMap[$y['id']] = $y['name'] ?? '';
                }
            }
        }

        $lookup = [];
        if (is_array($classItems)) {
            foreach ($classItems as $c) {
                if (empty($c['id']) || empty($c['name'])) {
                    continue;
                }
                $rawName = trim((string) $c['name']);
                $key = mb_strtolower($rawName);
                $yearId = $c['academic_year_id'] ?? ($c['academic_year']['id'] ?? '');
                $yearName = $yearMap[$yearId] ?? '';

                $entry = [
                    'id' => (string) $c['id'],
                    'name' => $rawName,
                    'academic_year_id' => (string) $yearId,
                    'academic_year_name' => (string) $yearName,
                ];

                $lookup[$key] = $entry;
                if ($yearName !== '') {
                    $lookup[mb_strtolower($rawName . ' (' . $yearName . ')')] = $entry;
                }
            }
        }

        return $lookup;
    }

    private function assignClassByName(string $studentId, string $className, array $classLookup): ?string
    {
        $key = mb_strtolower(trim($className));
        $target = $classLookup[$key] ?? null;

        if (!$target) {
            return 'Kelas "' . $className . '" tidak ditemukan di data master';
        }

        if ($target['academic_year_id'] === '') {
            return 'Tahun ajaran untuk kelas "' . $target['name'] . '" tidak ditemukan';
        }

        $res = ApiService::assignStudentClass($studentId, [
            'class_id' => $target['id'],
            'academic_year_id' => $target['academic_year_id'],
            'start_date' => now()->toDateString(),
        ]);

        if ($res->successful()) {
            return null;
        }

        return $res->json('message') ?? 'Penempatan ke kelas "' . $target['name'] . '" gagal disimpan';
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:2048',
        ], [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.file' => 'File tidak valid.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['csv', 'txt'], true)) {
            return redirect('/data-master/santri')->withErrors([
                'import' => 'File harus berformat CSV. Di Excel: File > Simpan Sebagai > CSV (Comma/Semicolon delimited).',
            ]);
        }

        $parsed = StudentCsv::parse((string) file_get_contents($file->getRealPath()));

        if ($parsed['fatal']) {
            return redirect('/data-master/santri')->withErrors(['import' => $parsed['fatal']]);
        }

        // Import bisa memakan waktu: satu permintaan API per santri (+ penempatan kelas jika diisi).
        @set_time_limit(300);

        $classLookup = [];
        foreach ($parsed['rows'] as $row) {
            if (!empty($row['class_name'])) {
                $classLookup = $this->buildClassLookup();
                break;
            }
        }

        $created = 0;
        $failures = [];
        $stoppedReason = null;

        foreach ($parsed['rows'] as $row) {
            $res = ApiService::createStudent($row['payload']);

            if ($res->status() === 401) {
                return $this->sessionExpiredRedirect();
            }

            if ($res->status() === 403) {
                $stoppedReason = 'Akun Anda tidak berhak menambah data santri. Import dihentikan.';
                break;
            }

            if ($res->successful()) {
                $created++;
                $createdId = $res->json('data.id') ?? $res->json('id');

                if (!empty($row['class_name'])) {
                    if (!$createdId) {
                        $failures[] = 'Baris ' . $row['line'] . ' (NIS ' . $row['payload']['nis'] . '): Santri tersimpan, tetapi ID tidak dikembalikan server untuk penempatan kelas "' . $row['class_name'] . '"';
                    } else {
                        $classErr = $this->assignClassByName((string) $createdId, (string) $row['class_name'], $classLookup);
                        if ($classErr !== null) {
                            $failures[] = 'Baris ' . $row['line'] . ' (NIS ' . $row['payload']['nis'] . '): Santri tersimpan, ' . $classErr;
                        }
                    }
                }
                continue;
            }

            $reason = $res->status() === 409
                ? 'NIS sudah terdaftar di sistem'
                : $this->apiFailure($res, 'ditolak server');
            $failures[] = 'Baris ' . $row['line'] . ' (NIS ' . $row['payload']['nis'] . '): ' . $reason;
        }

        $report = array_merge($parsed['errors'], $failures);
        if ($stoppedReason) {
            array_unshift($report, $stoppedReason);
        }

        $skipped = count($parsed['errors']) + count($failures);
        $redirect = redirect('/data-master/santri')->with('import_summary', [
            'berhasil' => $created,
            'dilewati' => $skipped,
        ]);

        if ($report) {
            $redirect = $redirect->with('import_report', array_slice($report, 0, 100));
        }

        if ($created > 0) {
            $redirect = $redirect->with('sukses', $created . ' santri berhasil diimpor' . ($skipped ? ', ' . $skipped . ' baris dilewati (lihat rincian di bawah).' : '.'));
        }

        return $redirect;
    }
}