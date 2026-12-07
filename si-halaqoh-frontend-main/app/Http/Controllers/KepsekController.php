<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;
use App\Services\ApiService;
use App\Support\Munaqosyah;
use Illuminate\Http\Request;

class KepsekController extends Controller
{
    use ResolvesHalaqohContext;

    /** Rapor resmi diminta satu per santri; batasi agar halaman daftar tetap cepat. */
    private const MAKS_SANTRI_DIHITUNG = 60;

    public function lihatData(Request $request)
    {
        return view('dashboard.kepsek', $this->getAuthUser() + [
            'ringkasanHalaqoh' => $this->ringkasanPerHalaqoh(),
        ]);
    }

    public function rapor(Request $request)
    {
        $semesters = $this->semesterOptions();
        $semesterId = $this->pilihSemester($semesters, $request->query('semester_id'));

        // Semua kelompok pada semester terpilih (termasuk yang sudah nonaktif, karena rapor lama tetap perlu dibuka).
        $groups = array_values(array_filter(
            $this->fetchAll(fn ($p) => ApiService::getHalaqoh($p), $semesterId ? ['semester_id' => $semesterId] : []),
            fn ($g) => !empty($g['id'])
        ));
        $selected = $this->pickGroup($groups, $request->query('halaqoh_id'));

        $baris = [];
        $dipotong = false;
        if ($selected) {
            $peta = $this->petaKategori();
            foreach ($this->membersOf($selected['id']) as $i => $m) {
                $row = ['id' => $m['student_id'], 'nama' => $m['nama'], 'nis' => $m['nis'], 'kelas' => '-', 'jumlah' => null, 'indeks' => null];

                if ($i >= self::MAKS_SANTRI_DIHITUNG) {
                    $dipotong = true;
                    $baris[] = $row;
                    continue;
                }

                $rapor = $this->susunRapor($m['student_id'], $semesterId, $peta);
                if ($rapor['ok']) {
                    $row['kelas'] = ($rapor['student']['class'] ?? '') ?: '-';
                    $row['jumlah'] = $rapor['jumlah'];
                    $row['indeks'] = $rapor['indeks'];
                }
                $baris[] = $row;
            }
        }

        return view('kepsek.rapor', $this->getAuthUser() + [
            'semesters' => $semesters,
            'semesterId' => $semesterId,
            'groups' => $groups,
            'selectedGroup' => $selected,
            'santriList' => $baris,
            'dipotong' => $dipotong,
            'batasHitung' => self::MAKS_SANTRI_DIHITUNG,
            'keputusan' => Munaqosyah::keputusan(),
        ]);
    }

    public function raporDetail(Request $request, string $id)
    {
        $semesters = $this->semesterOptions();
        $semesterId = $this->pilihSemester($semesters, $request->query('semester_id'));

        $peta = $this->petaKategori();
        $rapor = $this->susunRapor($id, $semesterId, $peta);
        abort_if(!$rapor['ok'] && $rapor['status'] === 404, 404);

        $halaqoh = $rapor['ok'] ? $this->cariHalaqoh($id, $semesterId, $request->query('halaqoh_id')) : null;
        $info = $rapor['ok'] ? $this->infoPenilaian($id, $semesterId, $peta) : ['waktu' => null, 'penguji' => null];

        return view('kepsek.rapor-detail', $this->getAuthUser() + [
            'rapor' => $rapor,
            'semesterId' => $semesterId,
            'halaqohId' => $halaqoh['id'] ?? null,
            'namaHalaqoh' => $halaqoh['name'] ?? null,
            'namaGuru' => $halaqoh ? $this->namaGuru($halaqoh) : null,
            'waktuMunaqosyah' => $info['waktu'],
            // Penguji yang tercatat pada nilai lebih utama; bila belum ada, pakai penguji yang ditetapkan Admin pada halaqoh.
            'namaPenguji' => $info['penguji'] ?? ($halaqoh['penguji_nama'] ?? null),
            'tanggalCetak' => Munaqosyah::tanggal(date('Y-m-d')),
            'kotaCetak' => Munaqosyah::KOTA_CETAK,
            'judul' => Munaqosyah::JUDUL,
            'keputusan' => Munaqosyah::keputusan(),
        ]);
    }

    // ------------------------------------------------------------------ data rapor

    /**
     * Susun nilai munaqosyah satu santri dari rapor resmi backend (getStudentReport).
     * Rapor resmi hanya membawa NAMA aspek (bukan kode), jadi nama dicocokkan ke daftar kategori
     * untuk mendapat kodenya; bobot sendiri selalu dicari lewat KODE.
     */
    private function susunRapor(string $studentId, ?string $semesterId, array $peta): array
    {
        $res = $semesterId
            ? ApiService::getStudentReportForSemester($studentId, $semesterId)
            : ApiService::getStudentReport($studentId);

        if (!$res->successful()) {
            return ['ok' => false, 'status' => $res->status(), 'pesan' => $this->apiFailure($res, 'Rapor tidak dapat dimuat.')];
        }

        $data = $res->json('data') ?? [];

        $nilaiPerKode = [];
        foreach ($data['tahsin'] ?? [] as $row) {
            $kode = $peta['kodeByNama'][mb_strtolower(trim((string) ($row['name'] ?? '')))] ?? null;
            if (!$kode || !isset(Munaqosyah::ASPEK[$kode]) || array_key_exists($kode, $nilaiPerKode)) {
                continue; // bukan aspek munaqosyah (misal Bacaan Terakhir) atau sudah terisi
            }
            $skor = $row['score'] ?? null;
            $nilaiPerKode[$kode] = $skor === null
                ? null
                : Munaqosyah::keSkala100((float) $skor, $peta['maksByKode'][$kode] ?? 100.0);
        }

        $aspek = [];
        $kurang = [];
        $no = 1;
        foreach (Munaqosyah::ASPEK as $kode => $a) {
            $nilai = $nilaiPerKode[$kode] ?? null;
            $jenisAda = isset($peta['kodeAda'][$kode]);
            $aspek[] = ['no' => $no++, 'label' => $a['label'], 'bobot' => $a['bobot'], 'nilai' => $nilai];
            if ($nilai === null) {
                $kurang[] = $a['label'] . ($jenisAda ? '' : ' (jenis penilaian belum ada di sistem)');
            }
        }

        $jumlah = Munaqosyah::jumlahNilai(array_replace(array_fill_keys(array_keys(Munaqosyah::ASPEK), null), $nilaiPerKode));

        return [
            'ok' => true,
            'student' => $data['student'] ?? [],
            'academic' => $data['academic'] ?? [],
            'aspek' => $aspek,
            'jumlah' => $jumlah,
            'indeks' => $jumlah !== null ? Munaqosyah::indeksKeputusan($jumlah) : null,
            'kurang' => $kurang,
        ];
    }

    /** Peta kategori penilaian: kode, nilai maksimal, dan pencocokan nama/id ke kode. */
    private function petaKategori(): array
    {
        $peta = ['kodeByNama' => [], 'kodeById' => [], 'maksByKode' => [], 'kodeAda' => []];

        foreach ($this->fetchAll(fn ($p) => ApiService::getAssessmentCategories($p)) as $c) {
            $kode = $c['code'] ?? null;
            if (!$kode) {
                continue;
            }
            $peta['kodeAda'][$kode] = true;
            $peta['maksByKode'][$kode] = (float) ($c['max_score'] ?? 100);
            if (!empty($c['id'])) {
                $peta['kodeById'][$c['id']] = $kode;
            }
            $nama = mb_strtolower(trim((string) ($c['name'] ?? '')));
            if ($nama !== '' && !isset($peta['kodeByNama'][$nama])) {
                $peta['kodeByNama'][$nama] = $kode;
            }
        }

        return $peta;
    }

    /**
     * Penilaian terakhir di antara kelima aspek: tanggalnya menjadi "Waktu Munaqosyah", dan nama guru
     * penguji dibaca dari catatan penilaian itu (lihat Munaqosyah::catatanPenguji).
     *
     * @return array{waktu: ?string, penguji: ?string}
     */
    private function infoPenilaian(string $studentId, ?string $semesterId, array $peta): array
    {
        $params = ['student_id' => $studentId];
        if ($semesterId) {
            $params['semester_id'] = $semesterId;
        }

        $terakhir = null;
        $penguji = null;
        foreach ($this->fetchAll(fn ($p) => ApiService::getAssessments($p), $params) as $a) {
            $kode = $peta['kodeById'][$a['assessment_category_id'] ?? ''] ?? null;
            if (!$kode || !isset(Munaqosyah::ASPEK[$kode])) {
                continue;
            }
            $tgl = substr((string) ($a['assessed_at'] ?? ''), 0, 10);
            if ($tgl === '') {
                continue;
            }
            $namaPenguji = Munaqosyah::pengujiDariCatatan($a['note'] ?? null);

            if ($terakhir === null || $tgl > $terakhir) {
                $terakhir = $tgl;
                $penguji = $namaPenguji;
            } elseif ($tgl === $terakhir && $penguji === null) {
                $penguji = $namaPenguji; // satu hari yang sama: ambil yang mencatat penguji
            }
        }

        return ['waktu' => $terakhir ? Munaqosyah::tanggal($terakhir) : null, 'penguji' => $penguji];
    }

    // ------------------------------------------------------------------ halaqoh, guru, semester

    /** Halaqoh tempat santri terdaftar pada semester itu; utamakan yang dikirim dari daftar. */
    private function cariHalaqoh(string $studentId, ?string $semesterId, ?string $preferredId): ?array
    {
        $groups = array_values(array_filter(
            $this->fetchAll(fn ($p) => ApiService::getHalaqoh($p), $semesterId ? ['semester_id' => $semesterId] : []),
            fn ($g) => !empty($g['id'])
        ));

        usort($groups, fn ($a, $b) => (int) (($b['id'] ?? '') === $preferredId) <=> (int) (($a['id'] ?? '') === $preferredId));

        foreach ($groups as $g) {
            if (collect($this->membersOf($g['id']))->contains('student_id', $studentId)) {
                return \App\Support\PengujiHalaqoh::terapkan($g);
            }
        }
        return null;
    }

    private function namaGuru(array $group): ?string
    {
        if (!empty($group['teacher']['full_name'])) {
            return $group['teacher']['full_name'];
        }
        if (!empty($group['teacher_id'])) {
            $res = ApiService::getTeacher($group['teacher_id']);
            if ($res->successful()) {
                return $res->json('data.full_name') ?: null;
            }
        }
        return null;
    }

    /** @return array<int, array{id:string, label:string}> terbaru dulu */
    private function semesterOptions(): array
    {
        $years = [];
        foreach ($this->fetchAll(fn ($p) => ApiService::getAcademicYears($p)) as $y) {
            if (!empty($y['id'])) {
                $years[$y['id']] = $y['name'] ?? '-';
            }
        }

        $opts = [];
        foreach ($this->fetchAll(fn ($p) => ApiService::getSemesters($p)) as $s) {
            if (empty($s['id'])) {
                continue;
            }
            $opts[] = [
                'id' => $s['id'],
                'label' => ($years[$s['academic_year_id'] ?? ''] ?? '-') . ' · ' . ($s['name'] ?? '-'),
                'mulai' => substr((string) ($s['start_date'] ?? ''), 0, 10),
            ];
        }
        usort($opts, fn ($a, $b) => strcmp($b['mulai'], $a['mulai']));

        return $opts;
    }

    private function pilihSemester(array $options, ?string $requested): ?string
    {
        $ids = array_column($options, 'id');
        if ($requested && in_array($requested, $ids, true)) {
            return $requested;
        }
        $current = $this->currentContext()[1] ?? null;
        if ($current && in_array($current, $ids, true)) {
            return $current;
        }
        return $ids[0] ?? null;
    }

    // ------------------------------------------------------------------ ringkasan dasbor kepala sekolah

    /**
     * Ringkasan per halaqoh pada semester berjalan: jumlah santri dan rata-rata Jumlah Nilai
     * santri yang kelima aspeknya sudah lengkap. Dihitung dari data penilaian per halaqoh
     * (satu panggilan per halaqoh), bukan rapor satu per satu, supaya dasbor tetap cepat.
     */
    protected function ringkasanPerHalaqoh(): array
    {
        $peta = $this->petaKategori();
        $semesterId = $this->currentContext()[1] ?? null;

        $out = [];
        foreach ($this->visibleGroups() as $g) {
            $members = $this->membersOf($g['id']);

            $params = ['halaqoh_id' => $g['id']];
            if ($semesterId) {
                $params['semester_id'] = $semesterId;
            }

            $perSantri = [];
            foreach ($this->fetchAll(fn ($p) => ApiService::getAssessments($p), $params) as $a) {
                $kode = $peta['kodeById'][$a['assessment_category_id'] ?? ''] ?? null;
                if (!$kode || !isset(Munaqosyah::ASPEK[$kode])) {
                    continue;
                }
                $perSantri[$a['student_id']][$kode] = Munaqosyah::keSkala100((float) ($a['score'] ?? 0), $peta['maksByKode'][$kode] ?? 100.0);
            }

            $jumlahSantri = [];
            foreach ($members as $m) {
                $j = Munaqosyah::jumlahNilai($perSantri[$m['student_id']] ?? []);
                if ($j !== null) {
                    $jumlahSantri[] = $j;
                }
            }

            $out[] = [
                'halaqoh' => $g['name'],
                'jumlahSantri' => count($members),
                'rataRata' => $jumlahSantri ? Munaqosyah::angka(array_sum($jumlahSantri) / count($jumlahSantri)) : null,
                'lengkap' => count($members) > 0 && count($jumlahSantri) === count($members),
            ];
        }

        return $out;
    }
}
