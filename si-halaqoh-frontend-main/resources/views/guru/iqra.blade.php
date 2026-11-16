@extends('layouts.dashboard')
@section('title', 'Progres Iqra Santri')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Progres Iqra Santri</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Pencatatan jilid Iqra, halaman terakhir, dan capaian membaca Al-Qur'an</p>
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
        <!-- Form Progres Iqra -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);"
             x-data="{ selectedStudentId: '', studentMap: {{ json_encode($students) }} }">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">Catat Progres Bacaan</h2>
            
            @if(count($students) === 0)
                <p style="font-size: 0.8125rem; color: #6b7280;">Belum ada santri bimbingan di kelompok halaqoh Anda.</p>
            @else
                <form method="POST" action="/guru/iqra" style="display: flex; flex-direction: column; gap: 0.875rem;">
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
                        <label for="iqra_level" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tingkat Bacaan / Jilid <span style="color: #dc2626;">*</span></label>
                        <select id="iqra_level" name="iqra_level" required
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                            <option value="IQRA_1">Iqra Jilid 1</option>
                            <option value="IQRA_2">Iqra Jilid 2</option>
                            <option value="IQRA_3">Iqra Jilid 3</option>
                            <option value="IQRA_4">Iqra Jilid 4</option>
                            <option value="IQRA_5">Iqra Jilid 5</option>
                            <option value="IQRA_6">Iqra Jilid 6</option>
                            <option value="AL_QURAN">Al-Qur'an</option>
                        </select>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                        <div>
                            <label for="last_page" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Halaman Terakhir</label>
                            <input id="last_page" name="last_page" type="number" min="0" value="1" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>
                        <div>
                            <label for="start_date" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tgl Mulai/Update</label>
                            <input id="start_date" name="start_date" type="date" value="{{ date('Y-m-d') }}" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>
                    </div>

                    <div>
                        <label for="status" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Status</label>
                        <select id="status" name="status"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                            <option value="IN_PROGRESS">Sedang Berjalan</option>
                            <option value="COMPLETED">Tamat / Lulus Jilid</option>
                        </select>
                    </div>

                    <div>
                        <label for="note" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Catatan Pembimbing</label>
                        <textarea id="note" name="note" rows="2" placeholder="Catatan tajwid / kelancaran santri"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;"></textarea>
                    </div>

                    <button type="submit" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #16a34a; border: none; border-radius: 0.5rem; cursor: pointer; margin-top: 0.5rem;">
                        Simpan Progres Bacaan
                    </button>
                </form>
            @endif
        </div>

        <!-- Tabel Riwayat Progres Iqra -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Riwayat Capaian Iqra ({{ count($records) }})</h2>
                <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Data riwayat tingkatan Iqra santri tersimpan di PostgreSQL</p>
            </div>

            @if(count($records) === 0)
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; padding: 3rem 0;">Belum ada catatan capaian Iqra yang tersimpan.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem; white-space: nowrap;">
                        <thead>
                            <tr style="border-bottom: 1px solid #e5e7eb; background-color: #f9fafb;">
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Nama Santri</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Tingkatan</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Hal. Terakhir</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Status</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($records as $r)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.75rem; font-weight: 600; color: #111827;">{{ $r['student']['full_name'] ?? '-' }}</td>
                                    <td style="padding: 0.75rem; color: #1f2937;">
                                        <span style="font-weight: 600; color: #047857;">{{ str_replace('_', ' ', $r['iqra_level']) }}</span>
                                    </td>
                                    <td style="padding: 0.75rem; font-family: monospace;">Hal. {{ $r['last_page'] }}</td>
                                    <td style="padding: 0.75rem;">
                                        @if(($r['status'] ?? '') === 'COMPLETED')
                                            <span style="padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #d1fae5; color: #065f46;">Lulus / Tamat</span>
                                        @else
                                            <span style="padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #dbeafe; color: #1e40af;">Sedang Berjalan</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem; color: #6b7280; max-width: 200px; overflow: hidden; text-overflow: ellipsis;">{{ $r['note'] ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
