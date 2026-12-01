<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesHalaqohContext;
use App\Services\ApiService;
use Illuminate\Http\Request;

class HalaqohMemberController extends Controller
{
    use ResolvesHalaqohContext;

    /**
     * Peta santri => kelompok yang sudah diikutinya pada periode berjalan.
     *
     * @return array<string, array{nama:string, groups: array<int, array{id:string, name:string}>}>
     */
    private function assignedStudents(array $groups): array
    {
        $assigned = [];
        foreach ($groups as $g) {
            foreach ($this->membersOf($g['id']) as $m) {
                $assigned[$m['student_id']]['nama'] = $m['nama'];
                $assigned[$m['student_id']]['groups'][] = ['id' => $g['id'], 'name' => $g['name'] ?? '-'];
            }
        }
        return $assigned;
    }

    public function index(Request $request)
    {
        // Hanya kelompok pada tahun ajaran & semester berjalan (tanpa fallback ke semua periode,
        // karena aturan "satu santri satu kelompok" berlaku per semester).
        $halaqohList = $this->visibleGroups(false);

        $selected = $this->pickGroup($halaqohList, $request->query('halaqoh_id'));
        $selectedHalaqohId = $selected['id'] ?? null;

        $members = $selectedHalaqohId ? $this->membersOf($selectedHalaqohId) : [];
        $assigned = $this->assignedStudents($halaqohList);

        // Santri yang belum punya kelompok di semester ini = satu-satunya yang boleh dialokasikan.
        $availableStudents = [];
        $assignedElsewhere = [];
        foreach ($this->fetchAll(fn ($p) => ApiService::getStudents($p)) as $s) {
            if (empty($s['id'])) {
                continue;
            }

            $row = [
                'id' => $s['id'],
                'nama' => $s['full_name'] ?? '-',
                'nis' => $s['nis'] ?? '-',
            ];

            if (isset($assigned[$s['id']])) {
                $inSelected = false;
                $otherNames = [];
                foreach ($assigned[$s['id']]['groups'] as $g) {
                    if ($g['id'] === $selectedHalaqohId) {
                        $inSelected = true;
                    } else {
                        $otherNames[] = $g['name'];
                    }
                }
                if (!$inSelected && $otherNames) {
                    $assignedElsewhere[] = $row + ['halaqoh' => implode(', ', $otherNames)];
                }
                continue;
            }

            $availableStudents[] = $row;
        }

        return view('data-master.halaqoh-members', array_merge($this->getAuthUser(), [
            'halaqohList' => $halaqohList,
            'selectedHalaqohId' => $selectedHalaqohId,
            'members' => $members,
            'availableStudents' => $availableStudents,
            'assignedElsewhere' => $assignedElsewhere,
        ]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'halaqoh_id' => 'required|uuid',
            'student_ids' => 'required|array',
            'student_ids.*' => 'uuid',
        ]);

        // Aturan bisnis: satu santri hanya boleh berada di satu kelompok per semester.
        // Backend belum menegakkan aturan ini (hanya cek pasangan kelompok+santri), jadi dijaga di sini.
        $groups = $this->visibleGroups(false);
        if (!in_array($data['halaqoh_id'], array_column($groups, 'id'), true)) {
            return back()->withErrors(['error' => 'Kelompok halaqoh tidak ditemukan pada semester berjalan. Muat ulang halaman lalu pilih kelompok lagi.']);
        }

        $assigned = $this->assignedStudents($groups);
        $conflicts = [];
        foreach ($data['student_ids'] as $studentId) {
            foreach ($assigned[$studentId]['groups'] ?? [] as $g) {
                if ($g['id'] !== $data['halaqoh_id']) {
                    $conflicts[] = ($assigned[$studentId]['nama'] ?? 'Santri') . ' sudah tergabung di ' . $g['name'];
                }
            }
        }

        if ($conflicts) {
            return back()->withErrors([
                'error' => implode('; ', array_unique($conflicts))
                    . '. Satu santri hanya boleh berada di satu kelompok halaqoh per semester; keluarkan dulu dari kelompok asalnya jika ingin memindahkan.',
            ]);
        }

        $res = ApiService::addHalaqohMembers($data['halaqoh_id'], $data['student_ids']);

        if ($res->status() === 401) {
            return $this->sessionExpiredRedirect();
        }

        if ($res->successful()) {
            return redirect('/data-master/halaqoh-members?halaqoh_id=' . $data['halaqoh_id'])
                ->with('sukses', 'Santri berhasil dialokasikan ke kelompok halaqoh.');
        }

        return back()->withErrors(['error' => $this->apiFailure($res, 'Gagal menambahkan anggota.')]);
    }

    public function destroy(Request $request, $halaqohId, $studentId)
    {
        $res = ApiService::removeHalaqohMember($halaqohId, $studentId);

        if ($res->successful() || $res->status() === 204) {
            return redirect('/data-master/halaqoh-members?halaqoh_id=' . $halaqohId)
                ->with('sukses', 'Santri berhasil dikeluarkan dari kelompok halaqoh.');
        }

        return back()->withErrors(['error' => 'Gagal mengeluarkan santri.']);
    }
}
