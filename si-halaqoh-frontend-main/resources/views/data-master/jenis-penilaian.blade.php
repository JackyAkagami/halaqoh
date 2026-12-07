@extends('layouts.dashboard')
@section('title', 'Jenis Penilaian')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Jenis Penilaian</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Aspek penilaian yang dipilih guru pada Input Nilai dan dihitung pada rapor Munaqosyah</p>
            </div>
            <a href="/dashboard-admin" style="font-size: 0.875rem; font-weight: 500; color: #2563eb; text-decoration: none;">← Kembali ke Input Data</a>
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

    {{-- Sinkronisasi lima aspek rapor --}}
    <div style="margin-bottom: 1.5rem; padding: 1rem 1.25rem; border-radius: 0.75rem; border: 1px solid {{ $perluSinkron ? '#fde68a' : '#bbf7d0' }}; background-color: {{ $perluSinkron ? '#fffbeb' : '#f0fdf4' }};">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div style="font-size: 0.8125rem; line-height: 1.5; color: {{ $perluSinkron ? '#92400e' : '#166534' }};">
                <strong>Lima aspek rapor:</strong>
                @foreach($aspek as $a){{ $a['label'] }} ({{ $a['bobot'] }}%){{ !$loop->last ? ', ' : '' }}@endforeach.
                <br>
                @if($perluSinkron)
                    @if(count($aspekHilang) > 0)
                        Belum ada di sistem: {{ implode(', ', $aspekHilang) }}.
                    @endif
                    Klik tombol di samping supaya Input Nilai guru dan rapor memakai aspek yang sama.
                @else
                    Semua aspek sudah ada dan sinkron dengan rapor.
                @endif
            </div>
            @if($perluSinkron)
                <form method="POST" action="/data-master/jenis-penilaian/sinkron-aspek">
                    @csrf
                    <button type="submit" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #d97706; border: none; border-radius: 0.5rem; cursor: pointer;">Sinkronkan Aspek Rapor</button>
                </form>
            @endif
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 340px 1fr; gap: 1.5rem; align-items: start;">
        <!-- Form -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">{{ $editData ? 'Edit Jenis Penilaian' : 'Tambah Jenis Penilaian' }}</h2>
            @if($editId && !$editData)
                <p style="font-size: 0.8125rem; color: #b91c1c; margin: 0 0 0.75rem 0;">Data yang ingin diedit tidak ditemukan.</p>
            @endif
            @php $kodeDikunci = $editData && isset($aspek[$editData['kode']]); @endphp
            <form method="POST" action="{{ $editData ? '/data-master/jenis-penilaian/'.$editId : '/data-master/jenis-penilaian' }}" style="display: flex; flex-direction: column; gap: 0.875rem;">
                @csrf
                @if($editData) @method('PUT') @endif

                <div>
                    <label for="nama" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nama Penilaian <span style="color: #dc2626;">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $editData['nama'] ?? '') }}" placeholder="Contoh: Kelancaran dan kefasihan" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    @error('nama')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="kode" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Kode <span style="color: #dc2626;">*</span></label>
                    <input id="kode" name="kode" type="text" value="{{ old('kode', $editData['kode'] ?? '') }}" placeholder="TAHSIN_KELANCARAN" required pattern="[A-Za-z0-9_]+"
                        @readonly($kodeDikunci)
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; font-family: monospace; border: 1px solid #d1d5db; border-radius: 0.5rem; {{ $kodeDikunci ? 'background-color: #f3f4f6; color: #6b7280;' : '' }}">
                    <p style="font-size: 0.75rem; color: #9ca3af; margin: 0.25rem 0 0 0;">{{ $kodeDikunci ? 'Kode aspek rapor dikunci agar tetap cocok dengan rapor.' : 'Huruf besar, angka, dan garis bawah, tanpa spasi.' }}</p>
                    @error('kode')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div>
                        <label for="max_score" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Skor Maksimal <span style="color: #dc2626;">*</span></label>
                        <input id="max_score" name="max_score" type="number" min="1" max="100" step="any" value="{{ old('max_score', $editData['max_score'] ?? 100) }}" required
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                        @error('max_score')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="sequence" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Urutan</label>
                        <input id="sequence" name="sequence" type="number" min="0" value="{{ old('sequence', $editData['sequence'] ?? '') }}" placeholder="Otomatis"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                </div>

                <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                    <button type="submit" style="flex: 1; padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #2563eb; border: none; border-radius: 0.5rem; cursor: pointer;">
                        {{ $editData ? 'Perbarui Data' : 'Simpan' }}
                    </button>
                    @if($editData)
                        <a href="/data-master/jenis-penilaian" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 500; color: #4b5563; background-color: #f3f4f6; border: 1px solid #d1d5db; border-radius: 0.5rem; text-decoration: none; text-align: center;">Batal</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Daftar Jenis Penilaian ({{ count($kategori) }})</h2>
                <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Hanya lima aspek rapor yang muncul di Input Nilai guru. Jenis lain tersimpan tetapi tidak ikut rapor Munaqosyah.</p>
            </div>

            @if(count($kategori) === 0)
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; padding: 3rem 0;">Belum ada jenis penilaian. Klik "Sinkronkan Aspek Rapor" di atas.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem; white-space: nowrap;">
                        <thead>
                            <tr style="background-color: #f9fafb; color: #4b5563; text-transform: uppercase; font-size: 0.6875rem; letter-spacing: 0.05em; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb;">
                                <th style="padding: 0.75rem 0.5rem; text-align: center;">Urutan</th>
                                <th style="padding: 0.75rem 0.5rem;">Nama</th>
                                <th style="padding: 0.75rem 0.5rem;">Kode</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: center;">Skor Maks.</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: center;">Rapor</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kategori as $id => $k)
                                @php $aspekRapor = $aspek[$k['kode']] ?? null; @endphp
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.75rem 0.5rem; text-align: center; font-family: monospace; color: #6b7280;">{{ $k['sequence'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; font-weight: 600; color: #111827;">{{ $k['nama'] }}@if(!$k['is_active']) <span style="font-weight: 400; color: #9ca3af;">(nonaktif)</span>@endif</td>
                                    <td style="padding: 0.75rem 0.5rem; font-family: monospace; color: #4b5563;">{{ $k['kode'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: center; color: #4b5563;">{{ rtrim(rtrim(number_format($k['max_score'], 2, '.', ''), '0'), '.') }}</td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: center;">
                                        @if($aspekRapor)
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #d1fae5; color: #065f46;">Bobot {{ $aspekRapor['bobot'] }}%</span>
                                        @else
                                            <span style="color: #9ca3af;">-</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: right;">
                                        <a href="/data-master/jenis-penilaian?edit={{ $id }}" style="font-size: 0.8125rem; font-weight: 500; color: #2563eb; text-decoration: none; margin-right: 0.75rem;">Edit</a>
                                        @if(!$aspekRapor)
                                            <form method="POST" action="/data-master/jenis-penilaian/{{ $id }}" style="display: inline;" onsubmit="return confirm('Hapus jenis penilaian ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" style="background: none; border: none; padding: 0; font-size: 0.8125rem; font-weight: 500; color: #dc2626; cursor: pointer;">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
