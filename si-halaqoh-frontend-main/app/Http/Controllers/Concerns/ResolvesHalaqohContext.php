<?php

namespace App\Http\Controllers\Concerns;

use App\Services\ApiService;
use App\Support\Labels;
use DateTime;

/**
 * Helper bersama untuk halaman yang bekerja per kelompok halaqoh
 * (absensi, nilai, iqra, tahfidz, anggota halaqoh).
 */
trait ResolvesHalaqohContext
{
    protected ?array $halaqohContextCache = null;

    protected ?array $materialNamesCache = null;

    /**
     * Ambil SEMUA halaman dari sebuah endpoint list.
     * Backend membatasi limit maksimum 100 per halaman, jadi limit=200 tidak
     * pernah berarti 200: data ke-101 dan seterusnya tidak akan terambil tanpa paginasi.
     */
    protected function fetchAll(callable $fetch, array $params = [], int $maxPages = 20): array
    {
        $params['limit'] = 100;
        $all = [];

        for ($page = 1; $page <= $maxPages; $page++) {
            $params['page'] = $page;
            $res = $fetch($params);
            if (!$res->successful()) {
                break;
            }

            $rows = $res->json('data');
            if (is_array($rows)) {
                $all = array_merge($all, $rows);
            }

            $totalPages = (int) ($res->json('meta.total_pages') ?? 1);
            if ($page >= $totalPages) {
                break;
            }
        }

        return $all;
    }

    /**
     * Tahun ajaran aktif + semester yang tanggalnya mencakup hari ini
     * (jika tidak ada, semester pertama tahun itu). Tidak ada ID yang di-hardcode:
     * bila tidak ada tahun ajaran aktif, kedua nilai null dan pemanggil
     * tidak menyaring berdasarkan periode.
     *
     * @return array{0: ?string, 1: ?string, 2: ?string, 3: ?string} [yearId, semesterId, yearName, semesterName]
     */
    protected function currentContext(): array
    {
        if ($this->halaqohContextCache !== null) {
            return $this->halaqohContextCache;
        }

        $yearId = null;
        $yearName = null;
        $semesterId = null;
        $semesterName = null;

        $years = $this->fetchAll(fn ($p) => ApiService::getAcademicYears($p), [], 1);
        foreach ($years as $y) {
            if (!empty($y['is_active']) && !empty($y['id'])) {
                $yearId = $y['id'];
                $yearName = $y['name'] ?? null;
                break;
            }
        }

        if ($yearId) {
            $semesters = $this->fetchAll(
                fn ($p) => ApiService::getSemesters($p),
                ['academic_year_id' => $yearId],
                1
            );

            $today = date('Y-m-d');
            foreach ($semesters as $s) {
                $start = substr((string) ($s['start_date'] ?? ''), 0, 10);
                $end = substr((string) ($s['end_date'] ?? ''), 0, 10);
                if (!empty($s['id']) && $start !== '' && $end !== '' && $today >= $start && $today <= $end) {
                    $semesterId = $s['id'];
                    $semesterName = $s['name'] ?? null;
                    break;
                }
            }
            if ($semesterId === null && !empty($semesters[0]['id'])) {
                $semesterId = $semesters[0]['id'];
                $semesterName = $semesters[0]['name'] ?? null;
            }
        }

        return $this->halaqohContextCache = [$yearId, $semesterId, $yearName, $semesterName];
    }

    /**
     * Kelompok halaqoh pada periode berjalan. Untuk guru, backend sudah membatasi
     * hanya kelompok miliknya. Jika $fallbackToAll true dan periode berjalan kosong,
     * tampilkan semua kelompok supaya halaman tidak kosong total.
     */
    protected function visibleGroups(bool $fallbackToAll = true): array
    {
        [$yearId, $semesterId] = $this->currentContext();

        $params = [];
        if ($yearId) {
            $params['academic_year_id'] = $yearId;
        }
        if ($semesterId) {
            $params['semester_id'] = $semesterId;
        }

        $groups = $this->fetchAll(fn ($p) => ApiService::getHalaqoh($p), $params);
        if (empty($groups) && $params && $fallbackToAll) {
            $groups = $this->fetchAll(fn ($p) => ApiService::getHalaqoh($p));
        }

        // Halaqoh yang dinonaktifkan admin tidak muncul lagi di halaman kerja (riwayatnya tetap tersimpan).
        return array_map(
            fn ($g) => \App\Support\PengujiHalaqoh::terapkan($g),
            array_values(array_filter($groups, fn ($g) => !empty($g['id']) && ($g['is_active'] ?? true) !== false))
        );
    }

    /** Kelompok terpilih dari query string; jika tidak valid, kelompok pertama. */
    protected function pickGroup(array $groups, ?string $requestedId): ?array
    {
        foreach ($groups as $g) {
            if ($requestedId && $g['id'] === $requestedId) {
                return $g;
            }
        }
        return $groups[0] ?? null;
    }

    /**
     * Anggota aktif sebuah kelompok, urut abjad.
     *
     * @return array<int, array{student_id:string, nis:string, nama:string, joined_at:string}>
     */
    protected function membersOf(string $groupId): array
    {
        $rows = $this->fetchAll(fn ($p) => ApiService::getHalaqohMembers($groupId, $p));

        $members = [];
        foreach ($rows as $m) {
            $st = $m['student'] ?? [];
            if (empty($st['id'])) {
                continue;
            }
            $members[] = [
                'student_id' => $st['id'],
                'nis' => $st['nis'] ?? '-',
                'nama' => $st['full_name'] ?? '-',
                'joined_at' => $m['joined_at'] ?? '-',
            ];
        }

        usort($members, fn ($a, $b) => strcasecmp($a['nama'], $b['nama']));
        return $members;
    }

    /**
     * Peta student_id => nama untuk riwayat. Endpoint absensi/nilai/iqra/tahfidz
     * di backend tidak menyertakan objek student, jadi nama harus dicocokkan sendiri.
     * ID yang belum dikenal (misal santri sudah keluar dari kelompok) dicari satu per satu,
     * maksimal 30 per halaman.
     *
     * @param  string[]  $studentIds
     * @param  array<string,string>  $known
     * @return array<string,string>
     */
    protected function resolveStudentNames(array $studentIds, array $known = []): array
    {
        $names = $known;
        $missing = array_values(array_unique(array_filter(
            $studentIds,
            fn ($id) => !empty($id) && !isset($names[$id])
        )));

        foreach (array_slice($missing, 0, 30) as $id) {
            $res = ApiService::getStudent($id);
            $names[$id] = $res->successful() ? ($res->json('data.full_name') ?? 'Santri') : 'Santri';
        }

        return $names;
    }

    /** @return array<string,string> id materi tahfidz => nama surah */
    protected function materialNames(): array
    {
        if ($this->materialNamesCache === null) {
            $this->materialNamesCache = [];
            foreach ($this->fetchAll(fn ($p) => ApiService::getTahfidzMaterials($p)) as $m) {
                if (!empty($m['id'])) {
                    $this->materialNamesCache[$m['id']] = $m['name'] ?? '-';
                }
            }
        }
        return $this->materialNamesCache;
    }

    /**
     * Progres terakhir tiap santri dalam satu kelompok: catatan Iqra dan hafalan terakhir.
     * Backend mengurutkan terbaru dulu, jadi kemunculan pertama per santri = yang terbaru.
     *
     * @return array<string, array{iqra: ?string, tahfidz: ?string}>
     */
    protected function progressByStudent(string $groupId): array
    {
        $firstPerStudent = function (array $rows): array {
            $latest = [];
            foreach ($rows as $r) {
                $sid = $r['student_id'] ?? null;
                if ($sid && !isset($latest[$sid])) {
                    $latest[$sid] = $r;
                }
            }
            return $latest;
        };

        $iqraRes = ApiService::getIqraProgress(['halaqoh_id' => $groupId, 'limit' => 100]);
        $iqraLatest = $firstPerStudent($iqraRes->successful() ? ($iqraRes->json('data') ?? []) : []);

        $tahfidzRes = ApiService::getTahfidzAssessments(['halaqoh_id' => $groupId, 'limit' => 100]);
        $tahfidzLatest = $firstPerStudent($tahfidzRes->successful() ? ($tahfidzRes->json('data') ?? []) : []);

        $materials = $tahfidzLatest ? $this->materialNames() : [];

        $result = [];
        foreach (array_unique(array_merge(array_keys($iqraLatest), array_keys($tahfidzLatest))) as $sid) {
            $iqra = null;
            if (isset($iqraLatest[$sid])) {
                $i = $iqraLatest[$sid];
                $iqra = Labels::iqraLevel($i['iqra_level'] ?? null)
                    . ' · hal. ' . ($i['last_page'] ?? '-')
                    . ' (' . Labels::iqraStatus($i['status'] ?? null) . ')';
            }

            $tahfidz = null;
            if (isset($tahfidzLatest[$sid])) {
                $t = $tahfidzLatest[$sid];
                $tahfidz = ($materials[$t['tahfidz_material_id'] ?? ''] ?? 'Surah')
                    . ' (' . Labels::tahfidzStatus($t['status'] ?? null) . ')';
            }

            $result[$sid] = ['iqra' => $iqra, 'tahfidz' => $tahfidz];
        }

        return $result;
    }

    /**
     * Data diri pengguna yang sedang login. Akun (username, email, nama, role) dari /auth/me;
     * NIP dan No. HP hanya ada pada data guru, dicari lewat teacher_id kelompok yang diampu
     * karena /auth/me tidak menyertakannya.
     *
     * @return array{nama:string, username:string, email:string, role:string, aktif:bool, nip:?string, phone:?string}
     */
    protected function loadOwnProfile(?array $groups = null): array
    {
        $sessionUser = session('user', []);
        $res = ApiService::me();
        $me = $res->successful() ? ($res->json('data') ?? []) : [];
        $user = array_merge(is_array($sessionUser) ? $sessionUser : [], is_array($me) ? $me : []);

        $profile = [
            'nama' => $user['full_name'] ?? 'Pengguna',
            'username' => $user['username'] ?? '-',
            'email' => $user['email'] ?? '-',
            'role' => strtoupper($user['role'] ?? ''),
            'aktif' => (bool) ($user['is_active'] ?? true),
            'nip' => null,
            'phone' => null,
        ];

        if ($profile['role'] === 'GURU') {
            if ($groups === null) {
                $gRes = ApiService::getHalaqoh(['limit' => 50]);
                $groups = $gRes->successful() ? ($gRes->json('data') ?? []) : [];
            }
            $teacherId = null;
            foreach ($groups as $g) {
                if (!empty($g['teacher_id'])) {
                    $teacherId = $g['teacher_id'];
                    break;
                }
            }
            if ($teacherId) {
                $tRes = ApiService::getTeacher($teacherId);
                if ($tRes->successful()) {
                    $profile['nip'] = $tRes->json('data.nip') ?: null;
                    $profile['phone'] = $tRes->json('data.phone') ?: null;
                }
            }
        }

        return $profile;
    }

    protected function validDate(?string $value, string $fallback): string
    {
        if ($value) {
            $d = DateTime::createFromFormat('Y-m-d', $value);
            if ($d && $d->format('Y-m-d') === $value) {
                return $value;
            }
        }
        return $fallback;
    }

    /** Pesan kegagalan dari envelope backend (message + detail field pertama). */
    protected function apiFailure($response, string $fallback): string
    {
        $message = $response->json('message') ?: $fallback;
        $errors = $response->json('errors');
        if (is_array($errors) && $errors) {
            $first = reset($errors);
            $detail = is_array($first) ? ($first[0] ?? '') : (string) $first;
            if ($detail !== '') {
                $message .= ' (' . $detail . ')';
            }
        }
        return $message;
    }

    protected function sessionExpiredRedirect()
    {
        session()->forget(['api_token', 'user']);
        return redirect('/login')->withErrors(['login' => 'Sesi login Anda telah berakhir. Silakan login kembali.']);
    }
}
