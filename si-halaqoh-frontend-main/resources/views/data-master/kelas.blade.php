@extends('layouts.dashboard')
@section('title', 'Data Kelas')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Data Kelas</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Tambah dan kelola data kelas MI Assa'adatul Abadiyah (Tahun Ajaran: {{ $activeYearName ?? 'Aktif' }})</p>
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

    <div style="display: grid; grid-template-columns: 340px 1fr; gap: 1.5rem; align-items: start;">
        <!-- Form Kelas -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">{{ $editData ? 'Edit Data Kelas' : 'Tambah Kelas Baru' }}</h2>
            <form method="POST" action="{{ $editData ? '/data-master/kelas/'.$editId : '/data-master/kelas' }}" style="display: flex; flex-direction: column; gap: 0.875rem;">
                @csrf
                @if($editData) @method('PUT') @endif

                <div>
                    <label for="nama" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nama Kelas <span style="color: #dc2626;">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $editData['nama'] ?? '') }}" placeholder="Contoh: Kelas 1-A" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    @error('nama')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="level" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tingkat / Level <span style="color: #dc2626;">*</span></label>
                    <input id="level" name="level" type="text" value="{{ old('level', $editData['level'] ?? '') }}" placeholder="Contoh: 1, 2, atau MI-1" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    @error('level')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="homeroom_teacher_id" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Wali Kelas <span style="font-weight: 400; color: #9ca3af;">(opsional)</span></label>
                    <select id="homeroom_teacher_id" name="homeroom_teacher_id"
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                        <option value="">-- Pilih Wali Kelas --</option>
                        @foreach($daftarGuru as $gId => $gNama)
                            <option value="{{ $gId }}" @selected(old('homeroom_teacher_id', $editData['homeroom_teacher_id'] ?? '') === $gId)>{{ $gNama }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                    <button type="submit" style="flex: 1; padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #2563eb; border: none; border-radius: 0.5rem; cursor: pointer; transition: background 0.2s;">
                        {{ $editData ? 'Perbarui Data' : 'Simpan Kelas' }}
                    </button>
                    @if($editData)
                        <a href="/data-master/kelas" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 500; color: #4b5563; background-color: #f3f4f6; border: 1px solid #d1d5db; border-radius: 0.5rem; text-decoration: none; text-align: center;">Batal</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Kelas -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Daftar Kelas ({{ count($kelas) }})</h2>
                <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Daftar rombongan belajar MI Assa'adatul Abadiyah</p>
            </div>

            @if(count($kelas) === 0)
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; padding: 3rem 0;">Belum ada data kelas. Silakan tambahkan melalui form di sebelah kiri.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem; white-space: nowrap;">
                        <thead>
                            <tr style="background-color: #f9fafb; color: #4b5563; text-transform: uppercase; font-size: 0.6875rem; letter-spacing: 0.05em; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb;">
                                <th style="padding: 0.75rem 0.5rem;">Nama Kelas</th>
                                <th style="padding: 0.75rem 0.5rem;">Tingkat / Level</th>
                                <th style="padding: 0.75rem 0.5rem;">Wali Kelas</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kelas as $id => $k)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.75rem 0.5rem; font-weight: 600; color: #111827;">{{ $k['nama'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; color: #4b5563;">
                                        <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 0.25rem; font-size: 0.6875rem; font-weight: 600; background-color: #eff6ff; color: #1e40af;">
                                            Tingkat {{ $k['level'] }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.75rem 0.5rem; color: #374151;">{{ $k['wali'] ?: '-' }}</td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: right;">
                                        <a href="/data-master/kelas?edit={{ $id }}" style="color: #2563eb; font-weight: 600; text-decoration: none; margin-right: 0.5rem;">Edit</a>
                                        <form method="POST" action="/data-master/kelas/{{ $id }}" style="display: inline;" onsubmit="return confirm('Hapus kelas {{ $k['nama'] }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" style="background: none; border: none; padding: 0; color: #dc2626; font-weight: 600; cursor: pointer;">Hapus</button>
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
@endsection
