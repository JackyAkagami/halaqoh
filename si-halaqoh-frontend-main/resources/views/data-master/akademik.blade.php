@extends('layouts.dashboard')
@section('title', 'Tahun Akademik & Semester')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Tahun Akademik & Semester</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Pengaturan periode tahun pelajaran dan semester MI Assa'adatul Abadiyah</p>
            </div>
            <a href="/dashboard-admin" style="font-size: 0.875rem; font-weight: 500; color: #2563eb; text-decoration: none;">&larr; Kembali ke Dasbor</a>
        </div>
    </div>

    @if(session('sukses'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
            style="margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background-color: #ecfdf5; color: #047857; font-size: 0.875rem; display: flex; justify-content: space-between; align-items: center;">
            <span>{{ session('sukses') }}</span>
            <button @click="show = false" style="background: none; border: none; font-size: 1.25rem; line-height: 1; cursor: pointer; color: #047857;">&times;</button>
        </div>
    @endif

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; align-items: start;">
        <!-- Kolom 1: Tahun Akademik -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Form Tambah Tahun -->
            <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">Tambah Tahun Akademik</h2>
                <form method="POST" action="/akademik/tahun" style="display: flex; flex-direction: column; gap: 0.875rem;">
                    @csrf
                    <div>
                        <label for="name" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nama Periode <span style="color: #dc2626;">*</span></label>
                        <input id="name" name="name" type="text" placeholder="Contoh: 2026/2027" required
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                        <div>
                            <label for="start_year" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tahun Mulai</label>
                            <input id="start_year" name="start_year" type="number" value="{{ date('Y') }}" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>
                        <div>
                            <label for="end_year" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tahun Selesai</label>
                            <input id="end_year" name="end_year" type="number" value="{{ date('Y') + 1 }}" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>
                    </div>

                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem; cursor: pointer;">
                        <input type="checkbox" name="is_active" value="1" checked style="width: 1rem; height: 1rem; accent-color: #16a34a;">
                        Jadikan tahun akademik aktif saat ini
                    </label>

                    <button type="submit" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #16a34a; border: none; border-radius: 0.5rem; cursor: pointer;">
                        Simpan Tahun Akademik
                    </button>
                </form>
            </div>

            <!-- Tabel Daftar Tahun -->
            <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
                <h3 style="font-size: 1rem; font-weight: 600; color: #1f2937; margin: 0 0 0.75rem 0;">Daftar Tahun Akademik</h3>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid #e5e7eb; background-color: #f9fafb;">
                                <th style="padding: 0.5rem 0.75rem; font-weight: 600; color: #4b5563;">Nama</th>
                                <th style="padding: 0.5rem 0.75rem; font-weight: 600; color: #4b5563;">Status</th>
                                <th style="padding: 0.5rem 0.75rem; font-weight: 600; color: #4b5563; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($years as $y)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.625rem 0.75rem; font-weight: 600; color: #111827;">{{ $y['name'] }}</td>
                                    <td style="padding: 0.625rem 0.75rem;">
                                        @if(!empty($y['is_active']))
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #d1fae5; color: #065f46;">Aktif</span>
                                        @else
                                            <span style="color: #9ca3af;">Tidak aktif</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.625rem 0.75rem; text-align: right;">
                                        <a href="/akademik/tahun?year_id={{ $y['id'] }}" style="color: #2563eb; text-decoration: none; font-weight: 600;">Lihat Semester &rarr;</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kolom 2: Semester -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Form Tambah Semester -->
            @if($selectedYearId)
                <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                    <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">Tambah Semester</h2>
                    <form method="POST" action="/akademik/semester" style="display: flex; flex-direction: column; gap: 0.875rem;">
                        @csrf
                        <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">

                        <div>
                            <label for="s_name" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nama Semester <span style="color: #dc2626;">*</span></label>
                            <input id="s_name" name="name" type="text" placeholder="Contoh: Semester Ganjil / Genap" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>

                        <div>
                            <label for="code" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Kode Semester</label>
                            <input id="code" name="code" type="text" placeholder="Contoh: SEM-1" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                            <div>
                                <label for="start_date" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tgl Mulai</label>
                                <input id="start_date" name="start_date" type="date" required
                                    style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                            </div>
                            <div>
                                <label for="end_date" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tgl Selesai</label>
                                <input id="end_date" name="end_date" type="date" required
                                    style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                            </div>
                        </div>

                        <button type="submit" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #2563eb; border: none; border-radius: 0.5rem; cursor: pointer;">
                            Simpan Semester
                        </button>
                    </form>
                </div>
            @endif

            <!-- Tabel Daftar Semester -->
            <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
                <h3 style="font-size: 1rem; font-weight: 600; color: #1f2937; margin: 0 0 0.75rem 0;">Daftar Semester (Tahun Terpilih)</h3>
                @if(count($semesters) === 0)
                    <p style="font-size: 0.8125rem; color: #6b7280; text-align: center; padding: 2rem 0;">Belum ada semester pada tahun akademik ini.</p>
                @else
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem;">
                            <thead>
                                <tr style="border-bottom: 1px solid #e5e7eb; background-color: #f9fafb;">
                                    <th style="padding: 0.5rem 0.75rem; font-weight: 600; color: #4b5563;">Nama</th>
                                    <th style="padding: 0.5rem 0.75rem; font-weight: 600; color: #4b5563;">Kode</th>
                                    <th style="padding: 0.5rem 0.75rem; font-weight: 600; color: #4b5563;">Periode Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($semesters as $s)
                                    <tr style="border-bottom: 1px solid #f3f4f6;">
                                        <td style="padding: 0.625rem 0.75rem; font-weight: 600; color: #111827;">{{ $s['name'] }}</td>
                                        <td style="padding: 0.625rem 0.75rem; font-family: monospace; color: #4b5563;">{{ $s['code'] }}</td>
                                        <td style="padding: 0.625rem 0.75rem; color: #6b7280;">{{ substr($s['start_date'], 0, 10) }} s/d {{ substr($s['end_date'], 0, 10) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
