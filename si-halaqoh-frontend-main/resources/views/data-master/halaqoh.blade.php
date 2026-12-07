@extends('layouts.dashboard')
@section('title', 'Data Halaqoh')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Data Halaqoh</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Tambah dan kelola kelompok halaqoh MI Assa'adatul Abadiyah (Periode: {{ $periodLabel ?? 'Aktif' }})</p>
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
        <!-- Form Halaqoh -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">{{ $editData ? 'Edit Data Halaqoh' : 'Tambah Halaqoh Baru' }}</h2>
            <form method="POST" action="{{ $editData ? '/data-master/halaqoh/'.$editId : '/data-master/halaqoh' }}" style="display: flex; flex-direction: column; gap: 0.875rem;">
                @csrf
                @if($editData) @method('PUT') @endif

                <div>
                    <label for="nama" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nama Halaqoh <span style="color: #dc2626;">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $editData['nama'] ?? '') }}" placeholder="Contoh: Halaqoh 1 / Abu Bakar" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    @error('nama')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                @if(!$editData)
                    <div>
                        <label for="guru" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Guru Pembimbing <span style="color: #dc2626;">*</span></label>
                        @if(count($daftarGuru) > 0)
                            <select id="guru" name="guru" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                                <option value="">-- Pilih Guru Pembimbing --</option>
                                @foreach($daftarGuru as $gId => $gNama)
                                    <option value="{{ $gId }}" @selected(old('guru', $editData['teacher_id'] ?? '') === $gId)>{{ $gNama }}</option>
                                @endforeach
                            </select>
                        @else
                            <input id="guru" name="guru" type="text" value="{{ old('guru', '') }}" placeholder="Contoh: Ust. Fauzan" required
                                style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                            <p style="font-size: 0.75rem; color: #9ca3af; margin-top: 0.25rem;">Belum ada guru di database — silakan buat data guru terlebih dahulu.</p>
                        @endif
                        @error('guru')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                    </div>
                @else
                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Guru Pembimbing Saat Ini</label>
                        <input type="text" value="{{ $editData['guru'] ?? '-' }}" disabled
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; background-color: #f9fafb; color: #6b7280;">
                        <p style="font-size: 0.75rem; color: #9ca3af; margin: 0.25rem 0 0 0;">Guru pembimbing belum dapat diubah dari aplikasi ini; perubahannya menunggu dukungan di server (backend).</p>
                    </div>
                @endif

                <div>
                    <label for="penguji" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Guru Penguji <span style="color: #dc2626;">*</span></label>
                    @if(count($daftarGuru) > 0)
                        <select id="penguji" name="penguji" required
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                            <option value="">-- Pilih Guru Penguji --</option>
                            @foreach($daftarGuru as $gId => $gNama)
                                <option value="{{ $gId }}" @selected(old('penguji', $editData['penguji_id'] ?? '') === $gId)>{{ $gNama }}</option>
                            @endforeach
                        </select>
                        <p style="font-size: 0.75rem; color: #9ca3af; margin: 0.25rem 0 0 0;">Guru yang menguji santri halaqoh ini. Namanya otomatis dicatat pada nilai dan dicetak di rapor.</p>
                    @else
                        <p style="font-size: 0.75rem; color: #dc2626;">Belum ada guru di database. Buat data guru terlebih dahulu.</p>
                    @endif
                    @error('penguji')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="materi" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Deskripsi / Materi Halaqoh <span style="font-weight: 400; color: #9ca3af;">(opsional)</span></label>
                    <textarea id="materi" name="materi" rows="3" placeholder="Contoh: Tahsin & Tahfidz Juz 30 / Iqra Jilid 1-3"
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">{{ old('materi', $editData['materi'] ?? '') }}</textarea>
                </div>

                <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                    <button type="submit" style="flex: 1; padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #2563eb; border: none; border-radius: 0.5rem; cursor: pointer; transition: background 0.2s;">
                        {{ $editData ? 'Perbarui Data' : 'Simpan Halaqoh' }}
                    </button>
                    @if($editData)
                        <a href="/data-master/halaqoh" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 500; color: #4b5563; background-color: #f3f4f6; border: 1px solid #d1d5db; border-radius: 0.5rem; text-decoration: none; text-align: center;">Batal</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Halaqoh -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Daftar Halaqoh ({{ count($halaqoh) }})</h2>
                <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Daftar kelompok bimbingan Quran</p>
            </div>

            @if(count($halaqoh) === 0)
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; padding: 3rem 0;">Belum ada data halaqoh. Silakan tambahkan melalui form di sebelah kiri.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem; white-space: nowrap;">
                        <thead>
                            <tr style="background-color: #f9fafb; color: #4b5563; text-transform: uppercase; font-size: 0.6875rem; letter-spacing: 0.05em; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb;">
                                <th style="padding: 0.75rem 0.5rem;">Nama Halaqoh</th>
                                <th style="padding: 0.75rem 0.5rem;">Guru Pembimbing</th>
                                <th style="padding: 0.75rem 0.5rem;">Guru Penguji</th>
                                <th style="padding: 0.75rem 0.5rem;">Deskripsi / Materi</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: center;">Status</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($halaqoh as $id => $h)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.75rem 0.5rem; font-weight: 600; color: #111827;">{{ $h['nama'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; color: #374151;">{{ $h['guru'] ?: '-' }}</td>
                                    <td style="padding: 0.75rem 0.5rem; color: {{ $h['penguji'] ? '#374151' : '#b45309' }};">{{ $h['penguji'] ?: 'Belum diatur' }}</td>
                                    <td style="padding: 0.75rem 0.5rem; color: #4b5563; max-width: 220px; overflow: hidden; text-overflow: ellipsis;" title="{{ $h['materi'] }}">{{ $h['materi'] ?: '-' }}</td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: center;">
                                        @if($h['is_active'])
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #d1fae5; color: #065f46;">Aktif</span>
                                        @else
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #f3f4f6; color: #374151;">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: right;">
                                        <a href="/data-master/halaqoh?edit={{ $id }}" style="color: #2563eb; font-weight: 600; text-decoration: none; margin-right: 0.5rem;">Edit</a>
                                        <form method="POST" action="/data-master/halaqoh/{{ $id }}/status" data-nama="{{ $h['nama'] }}" data-aktif="{{ $h['is_active'] ? '1' : '0' }}" style="display: inline; margin-right: 0.5rem;"
                                            onsubmit="return this.dataset.aktif === '1' ? confirm('Nonaktifkan halaqoh ' + this.dataset.nama + '? Halaqoh ini tidak muncul lagi di halaman guru, riwayatnya tetap tersimpan.') : true">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="is_active" value="{{ $h['is_active'] ? '0' : '1' }}">
                                            <button type="submit" style="background: none; border: none; padding: 0; color: {{ $h['is_active'] ? '#b45309' : '#047857' }}; font-weight: 600; cursor: pointer;">{{ $h['is_active'] ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <form method="POST" action="/data-master/halaqoh/{{ $id }}" data-nama="{{ $h['nama'] }}" style="display: inline;" onsubmit="return confirm('Hapus halaqoh ' + this.dataset.nama + '? Halaqoh yang sudah punya anggota atau riwayat tidak dapat dihapus.')">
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
