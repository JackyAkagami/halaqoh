<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;
use App\Services\ApiService;
use App\Support\Labels;
use App\Support\Munaqosyah;
use Illuminate\Http\Request;

class NilaiController extends Controller
{
    use ResolvesHalaqohContext;

    /** 30.0 -> 30, 17.5 -> 17.5 */
    private function fmt(float $n): int|float
    {
        return $n == floor($n) ? (int) $n : $n;
    }

    /** Jenis penilaian (kategori) yang aktif. */
    private function categories(): array
    {
        $all = $this->fetchAll(fn ($p) => ApiService::getAssessmentCategories($p));
        return array_values(array_filter($all, fn ($c) => !empty($c['id']) && ($c['is_active'] ?? true)));
    }

    /**
     * Guru yang dapat dipilih sebagai penguji, dari API guru. Backend hanya mengizinkan Admin dan Kepala
     * Sekolah melihat daftar semua guru; bila akun ini ditolak, tersisa guru pembimbing halaqoh yang dipilih.
     *
     * @return array{opsi: array<string,string>, terbatas: bool} opsi = id guru => nama
     */
    private function pengujiOptions(array $group): array
    {
        $opsi = [];
        foreach ($this->fetchAll(fn ($p) => ApiService::getTeachers($p)) as $t) {
            if (!empty($t['id'])) {
                $opsi[$t['id']] = $t['full_name'] ?? '-';
            }
        }

        $terbatas = false;
        if (!$opsi) {
            $terbatas = true;
            if (!empty($group['teacher_id'])) {
                $res = ApiService::getTeacher($group['teacher_id']);
                if ($res->successful() && $res->json('data.full_name')) {
                    $opsi[$group['teacher_id']] = $res->json('data.full_name');
                }
            }
        }

        uasort($opsi, 'strcasecmp');

        return ['opsi' => $opsi, 'terbatas' => $terbatas];
    }

    /** Pilihan awal: isian sebelumnya, lalu pilihan di URL, lalu penguji terakhir yang dipakai, lalu guru halaqoh. */
    private function pengujiDefault(array $opsi, array $group, ?string $dariUrl): ?string
    {
        foreach ([old('penguji_id'), $dariUrl, session('penguji_id'), $group['teacher_id'] ?? null] as $kandidat) {
            if ($kandidat && isset($opsi[$kandidat])) {
                return $kandidat;
            }
        }
        return array_key_first($opsi);
    }

    /** Nilai yang sudah ada untuk satu kelompok pada semester kelompok itu. */
    private function assessmentsOf(array $group): array
    {
        $params = ['halaqoh_id' => $group['id']];
        if (!empty($group['semester_id'])) {
            $params['semester_id'] = $group['semester_id'];
        }
        return $this->fetchAll(fn ($p) => ApiService::getAssessments($p), $params);
    }

    public function index(Request $request)
    {
        $groups = $this->visibleGroups();
        $selected = $this->pickGroup($groups, $request->query('halaqoh_id'));

        $semuaJenis = $request->query('semua') === '1';

        $categories = $this->categories();
        $categoryId = $request->query('category_id');
        $category = collect($categories)->firstWhere('id', $categoryId) ?? ($categories[0] ?? null);

        $santri = [];
        $riwayat = [];
        $penguji = ['opsi' => [], 'terbatas' => false];
        $pengujiDefault = null;

        if ($selected) {
            $penguji = $this->pengujiOptions($selected);
            $pengujiDefault = $this->pengujiDefault($penguji['opsi'], $selected, $request->query('penguji_id'));

            $members = $this->membersOf($selected['id']);

            // Semua penilaian kelompok ini pada semesternya (semua jenis). Dipakai untuk mengisi kolom nilai
            // dan untuk riwayat, lalu disaring sesuai jenis penilaian yang sedang dipilih.
            $semesterAssessments = $this->assessmentsOf($selected);

            // Nilai yang sudah tersimpan untuk jenis penilaian terpilih (satu nilai per santri per jenis per semester).
            $scoreByStudent = [];
            if ($category) {
                foreach ($semesterAssessments as $a) {
                    if (($a['assessment_category_id'] ?? null) === $category['id']) {
                        $scoreByStudent[$a['student_id']] = $a['score'] ?? null;
                    }
                }
            }

            // Progres terakhir per santri, supaya guru melihat konteks sebelum memberi angka.
            $progress = $this->progressByStudent($selected['id']);

            foreach ($members as $m) {
                $sid = $m['student_id'];
                $m['skor'] = $scoreByStudent[$sid] ?? null;
                $m['iqra'] = $progress[$sid]['iqra'] ?? null;
                $m['tahfidz'] = $progress[$sid]['tahfidz'] ?? null;
                $santri[] = $m;
            }

            // Riwayat mengikuti jenis penilaian yang dipilih; ?semua=1 menampilkan semua jenis sekaligus.
            $raw = array_slice(array_values(array_filter(
                $semesterAssessments,
                fn ($a) => $semuaJenis || ($category && ($a['assessment_category_id'] ?? null) === $category['id'])
            )), 0, 50);

            $known = [];
            foreach ($members as $m) {
                $known[$m['student_id']] = $m['nama'];
            }
            $names = $this->resolveStudentNames(array_column($raw, 'student_id'), $known);
            $categoryNames = [];
            $categoryMax = [];
            foreach ($categories as $c) {
                $categoryNames[$c['id']] = $c['name'] ?? '-';
                $categoryMax[$c['id']] = (float) ($c['max_score'] ?? 100);
            }

            foreach ($raw as $item) {
                $score = (float) ($item['score'] ?? 0);
                $max = $categoryMax[$item['assessment_category_id'] ?? ''] ?? 100.0;
                $riwayat[] = [
                    'id' => $item['id'] ?? null,
                    'tanggal' => $item['assessed_at'] ?? '-',
                    'nama' => $names[$item['student_id'] ?? ''] ?? 'Santri',
                    'penguji' => Munaqosyah::pengujiDariCatatan($item['note'] ?? null),
                    'jenis' => $categoryNames[$item['assessment_category_id'] ?? ''] ?? '-',
                    'nilai' => $score == floor($score) ? (int) $score : $score,
                    'maks' => $max == floor($max) ? (int) $max : $max,
                    // Predikat dihitung dari persentase terhadap nilai maksimal jenis penilaian itu.
                    'predikat' => Labels::predikat($max > 0 ? $score / $max * 100 : $score),
                ];
            }
        }

        return view('guru.nilai', array_merge($this->getAuthUser(), [
            'groups' => $groups,
            'selectedGroup' => $selected,
            'categories' => $categories,
            'selectedCategory' => $category,
            'semuaJenis' => $semuaJenis,
            'maxScore' => $category ? $this->fmt((float) ($category['max_score'] ?? 100)) : 100,
            'santri' => $santri,
            'riwayat' => $riwayat,
            'pengujiOpsi' => $penguji['opsi'],
            'pengujiTerbatas' => $penguji['terbatas'],
            'pengujiDefault' => $pengujiDefault,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'halaqoh_id' => 'required|uuid',
            'assessment_category_id' => 'required|uuid',
            'penguji_id' => 'required|uuid',
            'nilai' => 'required|array',
            'nilai.*' => 'nullable|integer|min:0|max:100',
        ]);

        $group = collect($this->visibleGroups())->firstWhere('id', $data['halaqoh_id']);
        if (!$group) {
            return back()->withErrors(['error' => 'Kelompok halaqoh tidak ditemukan. Muat ulang halaman lalu coba lagi.']);
        }

        $category = collect($this->categories())->firstWhere('id', $data['assessment_category_id']);
        if (!$category) {
            return back()->withErrors(['error' => 'Jenis penilaian tidak valid.']);
        }

        $pengujiNama = $this->pengujiOptions($group)['opsi'][$data['penguji_id'] ?? ''] ?? null;
        if ($pengujiNama === null) {
            return back()->withInput()->withErrors(['error' => 'Guru penguji tidak valid. Pilih guru dari daftar.']);
        }
        $catatan = Munaqosyah::catatanPenguji($pengujiNama);

        $memberNames = [];
        foreach ($this->membersOf($group['id']) as $m) {
            $memberNames[$m['student_id']] = $m['nama'];
        }

        // Setiap jenis penilaian punya rentang sendiri (misal Ketepatan Bacaan maks 30); backend menolak
        // skor di luar rentang, jadi dicek di sini supaya pesannya jelas dan tidak ada yang tersimpan setengah.
        $min = (float) ($category['min_score'] ?? 0);
        $max = (float) ($category['max_score'] ?? 100);
        $outOfRange = [];
        foreach ($data['nilai'] as $studentId => $skor) {
            if ($skor === null || $skor === '' || !isset($memberNames[$studentId])) {
                continue;
            }
            if ((float) $skor < $min || (float) $skor > $max) {
                $outOfRange[] = $memberNames[$studentId] . ' (' . $skor . ')';
            }
        }
        if ($outOfRange) {
            return back()->withInput()->withErrors([
                'error' => 'Nilai ' . ($category['name'] ?? '') . ' harus antara ' . $this->fmt($min) . ' dan ' . $this->fmt($max)
                    . '. Periksa: ' . implode(', ', $outOfRange) . '.',
            ]);
        }

        // Backend hanya mengizinkan satu nilai per santri per jenis per semester;
        // nilai yang sudah ada diperbarui, bukan ditolak sebagai duplikat.
        $existing = [];
        foreach ($this->assessmentsOf($group) as $a) {
            if (($a['assessment_category_id'] ?? null) === $category['id']) {
                $existing[$a['student_id']] = ['id' => $a['id'], 'score' => (float) ($a['score'] ?? -1), 'note' => (string) ($a['note'] ?? '')];
            }
        }

        $toCreate = [];
        $updated = 0;
        $unchanged = 0;
        $errors = [];
        $today = date('Y-m-d');

        foreach ($data['nilai'] as $studentId => $skor) {
            if ($skor === null || $skor === '' || !isset($memberNames[$studentId])) {
                continue;
            }

            $payload = [
                'student_id' => $studentId,
                'halaqoh_group_id' => $group['id'],
                'assessment_category_id' => $category['id'],
                'score' => (float) $skor,
                'note' => $catatan,
                'assessed_at' => $today,
            ];

            if (isset($existing[$studentId])) {
                // Penguji yang berubah juga dianggap perubahan, walau angkanya sama.
                if ($existing[$studentId]['score'] === (float) $skor && $existing[$studentId]['note'] === $catatan) {
                    $unchanged++;
                    continue;
                }
                $res = ApiService::updateAssessment($existing[$studentId]['id'], $payload);
                if ($res->status() === 401) {
                    return $this->sessionExpiredRedirect();
                }
                if ($res->successful()) {
                    $updated++;
                } else {
                    $errors[] = $memberNames[$studentId] . ': ' . $this->apiFailure($res, 'gagal diperbarui');
                }
                continue;
            }

            $toCreate[] = $payload;
        }

        $created = 0;
        if ($toCreate) {
            $res = ApiService::createAssessmentBulk($toCreate);
            if ($res->status() === 401) {
                return $this->sessionExpiredRedirect();
            }
            if ($res->successful()) {
                $created = count($toCreate);
            } else {
                $errors[] = 'Nilai baru gagal disimpan: ' . $this->apiFailure($res, 'terjadi kesalahan pada server');
            }
        }

        $redirect = redirect('/guru/nilai?' . http_build_query([
            'halaqoh_id' => $group['id'],
            'category_id' => $category['id'],
            'penguji_id' => $data['penguji_id'],
        ]));

        if ($created + $updated + $unchanged === 0) {
            return $errors
                ? $redirect->withErrors(['error' => $errors])
                : $redirect->withErrors(['error' => 'Belum ada nilai yang diisi. Isi minimal satu kolom nilai lalu simpan.']);
        }

        $parts = [];
        if ($created) {
            $parts[] = $created . ' baru';
        }
        if ($updated) {
            $parts[] = $updated . ' diperbarui';
        }
        if ($unchanged) {
            $parts[] = $unchanged . ' tidak berubah';
        }

        // Ingat penguji terakhir supaya tidak perlu memilih ulang tiap jenis penilaian.
        session()->put('penguji_id', $data['penguji_id']);

        $redirect = $redirect->with('sukses', 'Nilai ' . ($category['name'] ?? '') . ' ' . $group['name'] . ' tersimpan (' . implode(', ', $parts) . '), penguji: ' . $pengujiNama . '.');

        return $errors ? $redirect->withErrors(['error' => $errors]) : $redirect;
    }

    public function destroy(Request $request, string $id)
    {
        $data = $request->validate([
            'halaqoh_id' => 'required|uuid',
            'category_id' => 'nullable|uuid',
        ]);

        $res = ApiService::deleteAssessment($id);

        if ($res->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        $query = ['halaqoh_id' => $data['halaqoh_id']];
        if (!empty($data['category_id'])) {
            $query['category_id'] = $data['category_id'];
        }
        $back = redirect('/guru/nilai?' . http_build_query($query));

        if ($res->successful() || $res->status() === 204) {
            return $back->with('sukses', 'Nilai berhasil dihapus.');
        }
        if ($res->status() === 403) {
            return $back->withErrors(['error' => 'Anda hanya dapat menghapus nilai milik kelompok Anda sendiri.']);
        }
        if ($res->status() === 404) {
            return $back->withErrors(['error' => 'Nilai tidak ditemukan. Mungkin sudah dihapus.']);
        }

        return $back->withErrors(['error' => $this->apiFailure($res, 'Gagal menghapus nilai.')]);
    }
}
