<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class SantriController extends Controller
{
    private function fetchClasses(): array
    {
        $classesRes = ApiService::getClasses(['limit' => 100]);
        $classItems = $classesRes->successful() ? ($classesRes->json('data') ?? []) : [];

        $yearsRes = ApiService::getAcademicYears(['limit' => 100]);
        $yearItems = $yearsRes->successful() ? ($yearsRes->json('data') ?? []) : [];
        $yearMap = [];
        foreach ($yearItems as $y) {
            if (isset($y['id'])) {
                $yearMap[$y['id']] = $y['name'] ?? '';
            }
        }

        $classes = [];
        if (is_array($classItems)) {
            foreach ($classItems as $c) {
                if (isset($c['id'])) {
                    $yearId = $c['academic_year_id'] ?? ($c['academic_year']['id'] ?? '');
                    $yearName = $yearMap[$yearId] ?? '';
                    $classes[] = [
                        'id' => $c['id'],
                        'name' => $c['name'] ?? '-',
                        'level' => $c['level'] ?? '',
                        'academic_year_id' => $yearId,
                        'academic_year_name' => $yearName,
                    ];
                }
            }
        }

        return $classes;
    }

    private function assignClassIfSelected(string $studentId, ?string $classId, array $classes): ?string
    {
        if (empty($classId)) {
            return null;
        }

        $selectedClass = null;
        foreach ($classes as $c) {
            if (($c['id'] ?? '') === $classId) {
                $selectedClass = $c;
                break;
            }
        }

        if (!$selectedClass || empty($selectedClass['academic_year_id'])) {
            return 'Tahun ajaran untuk kelas terpilih tidak ditemukan.';
        }

        $res = ApiService::assignStudentClass($studentId, [
            'class_id' => $classId,
            'academic_year_id' => $selectedClass['academic_year_id'],
            'start_date' => now()->toDateString(),
        ]);

        if ($res->successful()) {
            return null;
        }

        return $res->json('message') ?? 'Data santri tersimpan, tetapi penempatan kelas gagal disimpan.';
    }

    public function index(Request $request)
    {
        $response = ApiService::getStudents(['limit' => 100]);

        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login Anda telah berakhir. Silakan login kembali.']);
        }

        $items = $response->successful() ? ($response->json('data') ?? []) : [];

        // Backend membatasi 100 data per halaman; ambil halaman berikutnya agar hasil import tidak "hilang" dari daftar.
        $totalPages = $response->successful() ? (int) ($response->json('meta.total_pages') ?? 1) : 1;
        for ($page = 2; $page <= min($totalPages, 20); $page++) {
            $next = ApiService::getStudents(['limit' => 100, 'page' => $page]);
            if (!$next->successful()) {
                break;
            }
            $items = array_merge($items, $next->json('data') ?? []);
        }

        $santri = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (isset($item['id'])) {
                    $santri[$item['id']] = [
                        'id' => $item['id'],
                        'nis' => $item['nis'] ?? '-',
                        'nisn' => $item['nisn'] ?? '-',
                        'nama' => $item['full_name'] ?? '-',
                        'gender' => ($item['gender'] ?? '') === 'PEREMPUAN' ? 'Perempuan' : 'Laki-Laki',
                        'gender_raw' => $item['gender'] ?? 'LAKI_LAKI',
                        'birth_place' => $item['birth_place'] ?? '',
                        'birth_date' => !empty($item['birth_date']) ? substr($item['birth_date'], 0, 10) : '',
                        'address' => $item['address'] ?? '',
                        'parent_name' => $item['parent_name'] ?? '',
                        'parent_phone' => $item['parent_phone'] ?? '',
                        'is_active' => isset($item['is_active']) ? (bool)$item['is_active'] : true,
                    ];
                }
            }
        }

        $classes = $this->fetchClasses();
        $editId = $request->query('edit');

        return view('data-master.santri', array_merge($this->getAuthUser(), [
            'santri' => $santri,
            'classes' => $classes,
            'editId' => $editId,
            'editData' => $editId && isset($santri[$editId]) ? $santri[$editId] : null,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:180',
            'nis' => 'nullable|string|max:40',
            'nisn' => 'nullable|string|max:40',
            'gender' => 'required|in:LAKI_LAKI,PEREMPUAN',
            'class_id' => 'nullable|string|max:64',
            'birth_place' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string',
            'parent_name' => 'nullable|string|max:180',
            'parent_phone' => 'nullable|string|max:30',
        ]);

        $nis = !empty($data['nis']) ? $data['nis'] : (string) time();

        $payload = [
            'nis' => $nis,
            'full_name' => $data['nama'],
            'gender' => $data['gender'],
            'is_active' => true,
        ];
        if (!empty($data['nisn'])) $payload['nisn'] = $data['nisn'];
        if (!empty($data['birth_place'])) $payload['birth_place'] = $data['birth_place'];
        if (!empty($data['birth_date'])) $payload['birth_date'] = $data['birth_date'];
        if (!empty($data['address'])) $payload['address'] = $data['address'];
        if (!empty($data['parent_name'])) $payload['parent_name'] = $data['parent_name'];
        if (!empty($data['parent_phone'])) $payload['parent_phone'] = $data['parent_phone'];

        $response = ApiService::createStudent($payload);

        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir. Silakan login kembali.']);
        }

        if ($response->successful()) {
            $createdId = $response->json('data.id') ?? $response->json('id');
            if ($createdId && !empty($data['class_id'])) {
                $classError = $this->assignClassIfSelected((string) $createdId, $data['class_id'], $this->fetchClasses());
                if ($classError) {
                    return redirect('/data-master/santri')
                        ->with('sukses', 'Data santri berhasil disimpan.')
                        ->withErrors(['class_id' => $classError]);
                }
            }
            return redirect('/data-master/santri')->with('sukses', 'Data santri berhasil disimpan melalui API backend.');
        }

        $msg = $response->json('message') ?? 'Gagal menyimpan data santri ke server API.';
        return redirect('/data-master/santri')->withErrors(['nama' => $msg]);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:180',
            'nis' => 'nullable|string|max:40',
            'nisn' => 'nullable|string|max:40',
            'gender' => 'required|in:LAKI_LAKI,PEREMPUAN',
            'class_id' => 'nullable|string|max:64',
            'birth_place' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string',
            'parent_name' => 'nullable|string|max:180',
            'parent_phone' => 'nullable|string|max:30',
        ]);

        $existing = ApiService::getStudent($id);
        $currentNis = $existing->successful() ? ($existing->json('data.nis') ?? '') : '';
        $nis = !empty($data['nis']) ? $data['nis'] : ($currentNis ?: (string) time());

        $payload = [
            'nis' => $nis,
            'full_name' => $data['nama'],
            'gender' => $data['gender'],
            'is_active' => true,
        ];
        if (!empty($data['nisn'])) $payload['nisn'] = $data['nisn'];
        if (!empty($data['birth_place'])) $payload['birth_place'] = $data['birth_place'];
        if (!empty($data['birth_date'])) $payload['birth_date'] = $data['birth_date'];
        if (!empty($data['address'])) $payload['address'] = $data['address'];
        if (!empty($data['parent_name'])) $payload['parent_name'] = $data['parent_name'];
        if (!empty($data['parent_phone'])) $payload['parent_phone'] = $data['parent_phone'];

        $response = ApiService::updateStudent($id, $payload);

        if ($response->status() === 401) {
            session()->forget(['api_token', 'user']);
            return redirect('/login')->withErrors(['login' => 'Sesi login telah berakhir. Silakan login kembali.']);
        }

        if ($response->successful()) {
            if (!empty($data['class_id'])) {
                $classError = $this->assignClassIfSelected((string) $id, $data['class_id'], $this->fetchClasses());
                if ($classError) {
                    return redirect('/data-master/santri')
                        ->with('sukses', 'Data santri berhasil diperbarui.')
                        ->withErrors(['class_id' => $classError]);
                }
            }
            return redirect('/data-master/santri')->with('sukses', 'Data santri berhasil diperbarui melalui API backend.');
        }

        return redirect('/data-master/santri')->withErrors(['nama' => 'Gagal memperbarui data santri.']);
    }

    public function destroy($id)
    {
        ApiService::deleteStudent($id);
        return redirect('/data-master/santri')->with('sukses', 'Data santri berhasil dihapus melalui API backend.');
    }
}