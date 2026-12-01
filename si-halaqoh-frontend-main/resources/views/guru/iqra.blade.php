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

    @if(!$selectedGroup)
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 2rem; text-align: center; color: #6b7280; font-size: 0.875rem;">
            Anda belum ditugaskan ke kelompok halaqoh mana pun. Hubungi Admin untuk menambahkan Anda ke kelompok halaqoh.
        </div>
    @else
    @include('partials.halaqoh-selector', ['action' => '/guru/iqra', 'groups' => $groups, 'selectedId' => $selectedGroup['id']])

    <div style="display: grid; grid-template-columns: 360px 1fr; gap: 1.5rem; align-items: start;">
        <!-- Form Progres Iqra -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">{{ $editData ? 'Edit Progres Bacaan' : 'Catat Progres Bacaan' }}</h2>
            @if($editMissing ?? false)
                <p style="font-size: 0.8125rem; color: #b45309; background-color: #fffbeb; border: 1px solid #fde68a; border-radius: 0.5rem; padding: 0.5rem 0.75rem; margin: 0 0 1rem 0;">Catatan yang mau diedit tidak ditemukan di kelompok ini. Mungkin sudah dihapus.</p>
            @endif
            @if($editData)
                <p style="font-size: 0.8125rem; color: #1e40af; background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 0.5rem; padding: 0.5rem 0.75rem; margin: 0 0 1rem 0;">Mode edit: ubah data lalu klik Simpan Perubahan.</p>
            @endif
            
            @if(count($santri) === 0)
                <p style="font-size: 0.8125rem; color: #6b7280;">Belum ada santri di {{ $selectedGroup['name'] }}.</p>
            @else
                <form method="POST" action="{{ $editData ? '/guru/iqra/' . $editData['id'] : '/guru/iqra' }}" style="display: flex; flex-direction: column; gap: 0.875rem;">
                    @csrf
                    @if($editData)
                        @method('PUT')
                        @if($editData['completion_date'] !== '')
                            <input type="hidden" name="completion_date" value="{{ $editData['completion_date'] }}">
                        @endif
                    @endif
                    <div>
                        <label for="student_id" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Pilih Santri <span style="color: #dc2626;">*</span></label>
                        <select id="student_id" name="student_id" required
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                            <option value="">-- Pilih Santri --</option>
                            @foreach($santri as $s)
                                <option value="{{ $s['student_id'] }}" @selected(old('student_id', $editData['student_id'] ?? null) === $s['student_id'])>{{ $s['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <input type="hidden" name="halaqoh_group_id" value="{{ $selectedGroup['id'] }}">

                    <div>
                        <label for="iqra_level" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tingkat Bacaan / Jilid <span style="color: #dc2626;">*</span></label>
                        <select id="iqra_level" name="iqra_level" required
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                            @foreach(['IQRA_1' => 'Iqra Jilid 1', 'IQRA_2' => 'Iqra Jilid 2', 'IQRA_3' => 'Iqra Jilid 3', 'IQRA_4' => 'Iqra Jilid 4', 'IQRA_5' => 'Iqra Jilid 5', 'IQRA_6' => 'Iqra Jilid 6', 'AL_QURAN' => "Al-Qur'an"] as $val => $label)
                                <option value="{{ $val }}" @selected(old('iqra_level', $editData['iqra_level'] ?? 'IQRA_1') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                        <div>
                            <label for="last_page" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Halaman Terakhir</label>
                            <input id="last_page" name="last_page" type="number" min="0" value="{{ old('last_page', $editData['last_page'] ?? 1) }}" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>
                        <div>
                            <label for="start_date" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tgl Mulai/Update</label>
                            <input id="start_date" name="start_date" type="date" value="{{ old('start_date', ($editData['start_date'] ?? '') ?: date('Y-m-d')) }}" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        </div>
                    </div>

                    <div>
                        <label for="status" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Status</label>
                        <select id="status" name="status"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                            <option value="IN_PROGRESS" @selected(old('status', $editData['status'] ?? 'IN_PROGRESS') === 'IN_PROGRESS')>Sedang Berjalan</option>
                            <option value="COMPLETED" @selected(old('status', $editData['status'] ?? 'IN_PROGRESS') === 'COMPLETED')>Tamat / Lulus Jilid</option>
                        </select>
                    </div>

                    <div>
                        <label for="note" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Catatan Pembimbing</label>
                        <textarea id="note" name="note" rows="2" placeholder="Catatan tajwid / kelancaran santri"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">{{ old('note', $editData['note'] ?? '') }}</textarea>
                    </div>

                    <button type="submit" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #16a34a; border: none; border-radius: 0.5rem; cursor: pointer; margin-top: 0.5rem;">
                        {{ $editData ? 'Simpan Perubahan' : 'Simpan Progres Bacaan' }}
                    </button>
                    @if($editData)
                        <a href="/guru/iqra?halaqoh_id={{ $selectedGroup['id'] }}" style="text-align: center; padding: 0.5rem 1rem; font-size: 0.8125rem; font-weight: 600; color: #4b5563; text-decoration: none; border: 1px solid #d1d5db; border-radius: 0.5rem;">Batal</a>
                    @endif
                </form>
            @endif
        </div>

        <!-- Tabel Riwayat Progres Iqra -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Riwayat Capaian Iqra {{ $selectedGroup['name'] }} ({{ count($records) }})</h2>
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
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($records as $r)
                                <tr style="border-bottom: 1px solid #f3f4f6;{{ ($editData['id'] ?? null) === $r['id'] ? ' background-color: #fffbeb;' : '' }}">
                                    <td style="padding: 0.75rem; font-weight: 600; color: #111827;">{{ $r['nama'] }}</td>
                                    <td style="padding: 0.75rem; color: #1f2937;">
                                        <span style="font-weight: 600; color: #047857;">{{ \App\Support\Labels::iqraLevel($r['iqra_level'] ?? null) }}</span>
                                    </td>
                                    <td style="padding: 0.75rem; font-family: monospace;">Hal. {{ $r['last_page'] }}</td>
                                    <td style="padding: 0.75rem;">
                                        @if(($r['status'] ?? '') === 'COMPLETED')
                                            <span style="padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #d1fae5; color: #065f46;">Lulus / Tamat</span>
                                        @else
                                            <span style="padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #dbeafe; color: #1e40af;">Sedang Berjalan</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem; color: #6b7280; max-width: 200px; overflow: hidden; text-overflow: ellipsis;">{{ ($r['note'] ?? '') ?: '-' }}</td>
                                    <td style="padding: 0.75rem;">
                                        <a href="/guru/iqra?halaqoh_id={{ $selectedGroup['id'] }}&edit={{ $r['id'] }}" style="font-size: 0.75rem; font-weight: 600; color: #2563eb; text-decoration: none; margin-right: 0.625rem;">Edit</a>
                                        <form method="POST" action="/guru/iqra/{{ $r['id'] }}" data-nama="{{ $r['nama'] }}" style="display: inline; margin: 0;"
                                            onsubmit="return confirm('Hapus catatan milik ' + this.dataset.nama + '? Data yang dihapus tidak bisa dikembalikan.')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="halaqoh_id" value="{{ $selectedGroup['id'] }}">
                                            <button type="submit" style="font-size: 0.75rem; font-weight: 600; color: #dc2626; background: none; border: none; cursor: pointer; padding: 0;">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    @endif
@endsection
