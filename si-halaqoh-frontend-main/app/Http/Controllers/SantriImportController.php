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

        // Import bisa memakan waktu: satu permintaan API per santri.
        @set_time_limit(300);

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
