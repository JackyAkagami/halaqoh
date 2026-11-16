@extends('layouts.dashboard')
@section('title', 'Penilaian Tahfidz')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Penilaian Hafalan Tahfidz</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Ujian setoran hafalan surah & ayat Al-Qur'an santri</p>
            </div>
            <a href="/dashboard-guru" style="font-size: 0.875rem; font-weight: 500; color: #2563eb; text-decoration: none;">&larr; Kembali ke Dasbor</a>
        </div>
    </div>

    @if(session('sukses'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
            style="margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background-color: #ecfdf5; color: #047857; font-size: 0.875rem; display: flex; justify-content: space-between; align-items: center;">
            <span>{{ session('sukses') }}</span>
            <button @click="show = false" style="background: none; border: none; font-size: 1.25rem; line-height: 1; cursor: pointer; color: #047857;">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div style="margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background-color: #fef2f2; color: #b91c1c; font-size: 0.875rem;">
            @foreach($errors->all() as $err)
                <p style="margin: 0;">{{ $err }}</p>
            @endforeach
        </div>
    @endif

    <div style="display: grid; grid-template-columns: 360px 1fr; gap: 1.5rem; align-items: start;">
        <!-- Form Penilaian Tahfidz -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);"
             x-data="{ selectedStudentId: '', studentMap: {{ json_encode($students) }} }">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">Input Setoran Hafalan</h2>
            
            @if(count($students) === 0)
                <p style="font-size: 0.8125rem; color: #6b7280;">Belum ada santri bimbingan di kelompok halaqoh Anda.</p>
            @else
                <form method="POST" action="/guru/tahfidz" style="display: flex; flex-direction: column; gap: 0.875rem;">
                    @csrf
                    <div>
                        <label for="student_id" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Pilih Santri <span style="color: #dc2626;">*</span></label>
                        <select id="student_id" name="student_id" x-model="selectedStudentId" required
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                            <option value="">-- Pilih Santri --</option>
                            @foreach($students as $s)
                                <option value="{{ $s['student_id'] }}">{{ $s['nama'] }} ({{ $s['halaqoh_name'] }})</option>
                            @endforeach
                        </select>
                    </div>

                    <input type="hidden" name="halaqoh_group_id" :value="studentMap[selectedStudentId] ? studentMap[selectedStudentId].halaqoh_id : ''">

                    <div>
                        <label for="tahfidz_material_id" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Surah Hafalan <span style="color: #dc2626;">*</span></label>
                        <select id="tahfidz_material_id" name="tahfidz_material_id" required
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                            <option value="">-- Pilih Surah --</option>
                            @foreach($materials as $m)
                                <option value="{{ $m['id'] }}">{{ $m['sequence'] }}. {{ $m['name'] }} (Surah ke-{{ $m['surah_number'] }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                        <div>
                            <label for="score" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nilai Skor (0-100) <span style="color: #dc2626;">*</span></label>
                            <input id="score" name="score" type="number" step="0.1" min="0" max="100" placeholder="85.5" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>
                        <div>
                            <label for="assessed_at" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tanggal Ujian</label>
                            <input id="assessed_at" name="assessed_at" type="date" value="{{ date('Y-m-d') }}" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>
                    </div>

                    <div>
                        <label for="status" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Hasil Penilaian</label>
                        <select id="status" name="status"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                            <option value="COMPLETED">Lulus / Mutqin</option>
                            <option value="IN_PROGRESS">Mengulang / Perbaikan</option>
                            <option value="NOT_STARTED">Belum Lulus</option>
                        </select>
                    </div>

                    <div>
                        <label for="note" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Catatan Tajwid & Kelancaran</label>
                        <textarea id="note" name="note" rows="2" placeholder="Contoh: Makharijul huruf sangat baik, perhatikan mad jaiz"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;"></textarea>
                    </div>

                    <button type="submit" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #16a34a; border: none; border-radius: 0.5rem; cursor: pointer; margin-top: 0.5rem;">
                        Simpan Penilaian Tahfidz
                    </button>
                </form>
            @endif
        </div>

        <!-- Tabel Riwayat Penilaian Tahfidz -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Riwayat Ujian Tahfidz ({{ count($records) }})</h2>
                <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Rekap hasil setoran hafalan surah dari PostgreSQL</p>
            </div>

            @if(count($records) === 0)
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; padding: 3rem 0;">Belum ada hasil setoran hafalan yang tercatat.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem; white-space: nowrap;">
                        <thead>
                            <tr style="border-bottom: 1px solid #e5e7eb; background-color: #f9fafb;">
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Tanggal</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Nama Santri</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Surah</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563; text-align: center;">Skor</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Status</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($records as $r)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.75rem; color: #6b7280;">{{ substr($r['assessed_at'], 0, 10) }}</td>
                                    <td style="padding: 0.75rem; font-weight: 600; color: #111827;">{{ $r['student']['full_name'] ?? '-' }}</td>
                                    <td style="padding: 0.75rem; font-weight: 600; color: #047857;">{{ $r['material']['name'] ?? '-' }}</td>
                                    <td style="padding: 0.75rem; text-align: center; font-weight: 700; color: #1d4ed8;">{{ $r['score'] ?? '-' }}</td>
                                    <td style="padding: 0.75rem;">
                                        @if(($r['status'] ?? '') === 'COMPLETED')
                                            <span style="padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #d1fae5; color: #065f46;">Mutqin</span>
                                        @elseif(($r['status'] ?? '') === 'IN_PROGRESS')
                                            <span style="padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #fef3c7; color: #b45309;">Mengulang</span>
                                        @else
                                            <span style="padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #fee2e2; color: #b91c1c;">Belum Lulus</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem; color: #6b7280; max-width: 180px; overflow: hidden; text-overflow: ellipsis;">{{ $r['note'] ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
