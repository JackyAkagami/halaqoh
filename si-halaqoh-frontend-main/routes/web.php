<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AssessmentCategoryController;
use App\Http\Controllers\GuruDashboardController;
use App\Http\Controllers\HalaqohMemberController;
use App\Http\Controllers\AcademicController;
use App\Http\Controllers\IqraProgressController;
use App\Http\Controllers\TahfidzAssessmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SantriImportController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\HalaqohController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\NilaiController;
use App\Http\Controllers\KepsekController;

Route::redirect('/', '/login');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(\App\Http\Middleware\EnsureApiAuthenticated::class)->group(function () {
    Route::get('/dashboard-admin', [AdminDashboardController::class, 'index']);

    Route::get('/dashboard-guru', [GuruDashboardController::class, 'index']);
    Route::get('/profil', [ProfilController::class, 'show']);

    Route::get('/dashboard-kepsek', [KepsekController::class, 'lihatData']);
    Route::get('/kepsek/rapor', [KepsekController::class, 'rapor']);
    Route::get('/kepsek/rapor/{id}', [KepsekController::class, 'raporDetail'])->whereUuid('id');

    Route::get('/data-master/santri', [SantriController::class, 'index']);
    Route::get('/data-master/santri/template', [SantriImportController::class, 'template']);
    Route::post('/data-master/santri/import', [SantriImportController::class, 'import']);
    Route::post('/data-master/santri', [SantriController::class, 'store']);
    Route::put('/data-master/santri/{id}', [SantriController::class, 'update']);
    Route::delete('/data-master/santri/{id}', [SantriController::class, 'destroy']);

    Route::get('/data-master/guru', [GuruController::class, 'index']);
    Route::post('/data-master/guru', [GuruController::class, 'store']);
    Route::put('/data-master/guru/{id}', [GuruController::class, 'update']);
    Route::delete('/data-master/guru/{id}', [GuruController::class, 'destroy']);

    Route::get('/data-master/user', [UserController::class, 'index']);
    Route::post('/data-master/user', [UserController::class, 'store']);
    Route::put('/data-master/user/{id}', [UserController::class, 'update']);
    Route::delete('/data-master/user/{id}', [UserController::class, 'destroy']);

    Route::get('/data-master/kelas', [KelasController::class, 'index']);
    Route::post('/data-master/kelas', [KelasController::class, 'store']);
    Route::put('/data-master/kelas/{id}', [KelasController::class, 'update']);
    Route::delete('/data-master/kelas/{id}', [KelasController::class, 'destroy']);

    Route::get('/data-master/materi', [MateriController::class, 'index']);
    Route::post('/data-master/materi', [MateriController::class, 'store']);
    Route::put('/data-master/materi/{id}', [MateriController::class, 'update']);
    Route::delete('/data-master/materi/{id}', [MateriController::class, 'destroy']);

    Route::get('/data-master/jenis-penilaian', [AssessmentCategoryController::class, 'index']);
    Route::post('/data-master/jenis-penilaian', [AssessmentCategoryController::class, 'store']);
    Route::post('/data-master/jenis-penilaian/sinkron-aspek', [AssessmentCategoryController::class, 'sinkronAspek']);
    Route::put('/data-master/jenis-penilaian/{id}', [AssessmentCategoryController::class, 'update'])->whereUuid('id');
    Route::delete('/data-master/jenis-penilaian/{id}', [AssessmentCategoryController::class, 'destroy'])->whereUuid('id');

    Route::get('/data-master/halaqoh', [HalaqohController::class, 'index']);
    Route::post('/data-master/halaqoh', [HalaqohController::class, 'store']);
    Route::put('/data-master/halaqoh/{id}', [HalaqohController::class, 'update']);
    Route::put('/data-master/halaqoh/{id}/status', [HalaqohController::class, 'toggleStatus'])->whereUuid('id');
    Route::delete('/data-master/halaqoh/{id}', [HalaqohController::class, 'destroy']);

    Route::get('/data-master/halaqoh-members', [HalaqohMemberController::class, 'index']);
    Route::post('/data-master/halaqoh-members', [HalaqohMemberController::class, 'store']);
    Route::delete('/data-master/halaqoh-members/{halaqohId}/{studentId}', [HalaqohMemberController::class, 'destroy']);

    Route::get('/akademik/tahun', [AcademicController::class, 'index']);
    Route::post('/akademik/tahun', [AcademicController::class, 'storeYear']);
    Route::post('/akademik/semester', [AcademicController::class, 'storeSemester']);

    Route::get('/guru/absensi', [AbsensiController::class, 'index']);
    Route::post('/guru/absensi', [AbsensiController::class, 'store']);

    Route::get('/guru/nilai', [NilaiController::class, 'index']);
    Route::post('/guru/nilai', [NilaiController::class, 'store']);
    Route::delete('/guru/nilai/{id}', [NilaiController::class, 'destroy'])->whereUuid('id');

    Route::get('/guru/iqra', [IqraProgressController::class, 'index']);
    Route::post('/guru/iqra', [IqraProgressController::class, 'store']);
    Route::put('/guru/iqra/{id}', [IqraProgressController::class, 'update'])->whereUuid('id');
    Route::delete('/guru/iqra/{id}', [IqraProgressController::class, 'destroy'])->whereUuid('id');

    Route::get('/guru/tahfidz', [TahfidzAssessmentController::class, 'index']);
    Route::post('/guru/tahfidz', [TahfidzAssessmentController::class, 'store']);
    Route::put('/guru/tahfidz/{id}', [TahfidzAssessmentController::class, 'update'])->whereUuid('id');
    Route::delete('/guru/tahfidz/{id}', [TahfidzAssessmentController::class, 'destroy'])->whereUuid('id');
});