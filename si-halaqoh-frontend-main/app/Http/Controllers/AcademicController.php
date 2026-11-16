<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class AcademicController extends Controller
{
    public function index(Request $request)
    {
        $resYears = ApiService::getAcademicYears(['limit' => 50]);
        $years = $resYears->successful() ? ($resYears->json('data') ?? []) : [];

        $selectedYearId = $request->query('year_id');
        if (!$selectedYearId && !empty($years[0]['id'])) {
            $selectedYearId = $years[0]['id'];
        }

        $semesters = [];
        if ($selectedYearId) {
            $resSem = ApiService::getSemesters(['academic_year_id' => $selectedYearId, 'limit' => 50]);
            $semesters = $resSem->successful() ? ($resSem->json('data') ?? []) : [];
        }

        return view('data-master.akademik', array_merge($this->getAuthUser(), [
            'years' => $years,
            'selectedYearId' => $selectedYearId,
            'semesters' => $semesters,
        ]));
    }

    public function storeYear(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:20',
            'start_year' => 'required|integer|min:1900|max:2200',
            'end_year' => 'required|integer|min:1900|max:2201',
            'is_active' => 'nullable|boolean',
        ]);

        $payload = [
            'name' => $data['name'],
            'start_year' => (int)$data['start_year'],
            'end_year' => (int)$data['end_year'],
            'is_active' => $request->has('is_active'),
        ];

        $res = ApiService::createAcademicYear($payload);

        if ($res->successful()) {
            return redirect('/akademik/tahun')->with('sukses', 'Tahun akademik berhasil dibuat.');
        }

        $msg = $res->json('message') ?? 'Gagal menambahkan tahun akademik.';
        return back()->withErrors(['name' => $msg]);
    }

    public function storeSemester(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|uuid',
            'name' => 'required|string|max:80',
            'code' => 'required|string|max:20',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        $res = ApiService::createSemester($data);

        if ($res->successful()) {
            return redirect('/akademik/tahun?year_id=' . $data['academic_year_id'])
                ->with('sukses', 'Semester berhasil ditambahkan.');
        }

        $msg = $res->json('message') ?? 'Gagal menambahkan semester.';
        return back()->withErrors(['semester_name' => $msg]);
    }
}
