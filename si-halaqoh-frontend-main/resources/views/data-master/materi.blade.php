@extends('layouts.dashboard')
@section('title', 'Data Materi')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Data Materi Tahfidz</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Tambah dan kelola materi target hafalan surah & ayat MI Assa'adatul Abadiyah</p>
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

    <div style="margin-bottom: 1.5rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background-color: #eff6ff; color: #1e40af; font-size: 0.8125rem; line-height: 1.5;">
        <strong>Fungsi menu ini:</strong> daftar materi di sini adalah kurikulum hafalan (surah) yang muncul sebagai pilihan pada menu
        <strong>Penilaian Tahfidz</strong> milik guru saat mencatat setoran hafalan santri. Kolom <em>Urutan</em> menentukan urutan surah di daftar pilihan tersebut.
        Progres bacaan Iqra tidak memakai materi ini; guru mencatatnya lewat menu <strong>Progres Iqra</strong>.
    </div>

    <div style="display: grid; grid-template-columns: 340px 1fr; gap: 1.5rem; align-items: start;">
        <!-- Form Materi -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">{{ $editData ? 'Edit Materi' : 'Tambah Materi Baru' }}</h2>
            <form method="POST" action="{{ $editData ? '/data-master/materi/'.$editId : '/data-master/materi' }}" style="display: flex; flex-direction: column; gap: 0.875rem;">
                @csrf
                @if($editData) @method('PUT') @endif

                <div>
                    <label for="nama" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nama Materi <span style="color: #dc2626;">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $editData['nama'] ?? '') }}" placeholder="Contoh: An-Naba' (1-40)" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    @error('nama')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div>
                        <label for="kode" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Kode</label>
                        <input id="kode" name="kode" type="text" value="{{ old('kode', $editData['kode'] ?? '') }}" placeholder="Otomatis"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                    <div>
                        <label for="surah_number" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">No. Surah (1-114) <span style="color: #dc2626;">*</span></label>
                        <input id="surah_number" name="surah_number" type="number" min="1" max="114" value="{{ old('surah_number', $editData['surah_number'] ?? 78) }}" required
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div>
                        <label for="ayat_start" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Ayat Mulai</label>
                        <input id="ayat_start" name="ayat_start" type="number" min="1" value="{{ old('ayat_start', $editData['ayat_start'] ?? '') }}" placeholder="1"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                    <div>
                        <label for="ayat_end" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Ayat Akhir</label>
                        <input id="ayat_end" name="ayat_end" type="number" min="1" value="{{ old('ayat_end', $editData['ayat_end'] ?? '') }}" placeholder="40"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                </div>

                <div>
                    <label for="sequence" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Urutan / Sequence</label>
                    <input id="sequence" name="sequence" type="number" min="0" value="{{ old('sequence', $editData['sequence'] ?? 1) }}"
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                </div>

                <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                    <button type="submit" style="flex: 1; padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #2563eb; border: none; border-radius: 0.5rem; cursor: pointer; transition: background 0.2s;">
                        {{ $editData ? 'Perbarui Data' : 'Simpan Materi' }}
                    </button>
                    @if($editData)
                        <a href="/data-master/materi" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 500; color: #4b5563; background-color: #f3f4f6; border: 1px solid #d1d5db; border-radius: 0.5rem; text-decoration: none; text-align: center;">Batal</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Materi -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Daftar Materi Tahfidz ({{ count($materi) }})</h2>
                <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Daftar kurikulum hafalan Al-Qur'an / juz 'amma</p>
            </div>

            @if(count($materi) === 0)
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; padding: 3rem 0;">Belum ada data materi. Silakan tambahkan melalui form di sebelah kiri.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem; white-space: nowrap;">
                        <thead>
                            <tr style="background-color: #f9fafb; color: #4b5563; text-transform: uppercase; font-size: 0.6875rem; letter-spacing: 0.05em; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb;">
                                <th style="padding: 0.75rem 0.5rem;">Kode</th>
                                <th style="padding: 0.75rem 0.5rem;">Nama Materi</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: center;">No. Surah</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: center;">Rentang Ayat</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: center;">Urutan</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: center;">Status</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($materi as $id => $m)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.75rem 0.5rem; font-family: monospace; font-weight: 600; color: #111827;">{{ $m['kode'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; font-weight: 600; color: #111827;">{{ $m['nama'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: center; font-family: monospace; color: #4b5563;">{{ $m['surah_number'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: center; color: #4b5563;">
                                        @if(!empty($m['ayat_start']) && !empty($m['ayat_end']))
                                            Ayat {{ $m['ayat_start'] }} - {{ $m['ayat_end'] }}
                                        @elseif(!empty($m['ayat_start']))
                                            Ayat {{ $m['ayat_start'] }}+
                                        @else
                                            Lengkap
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: center; font-family: monospace; color: #6b7280;">{{ $m['sequence'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: center;">
                                        @if($m['is_active'])
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #d1fae5; color: #065f46;">Aktif</span>
                                        @else
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #f3f4f6; color: #374151;">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: right;">
                                        <a href="/data-master/materi?edit={{ $id }}" style="color: #2563eb; font-weight: 600; text-decoration: none; margin-right: 0.5rem;">Edit</a>
                                        <form method="POST" action="/data-master/materi/{{ $id }}" style="display: inline;" onsubmit="return confirm('Hapus materi {{ $m['nama'] }}?')">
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
