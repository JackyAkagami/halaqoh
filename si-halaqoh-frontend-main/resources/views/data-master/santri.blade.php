@extends('layouts.dashboard')
@section('title', 'Data Santri')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Data Santri</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Kelola data santri MI Assa'adatul Abadiyah</p>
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

    @if($errors->has('import'))
        <div style="margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background-color: #fef2f2; color: #b91c1c; font-size: 0.875rem;">
            {{ $errors->first('import') }}
        </div>
    @endif

    @if(session('import_summary'))
        <div style="margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background-color: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 0.8125rem;">
            <p style="margin: 0; font-weight: 600;">
                Hasil import: {{ session('import_summary')['berhasil'] }} berhasil, {{ session('import_summary')['dilewati'] }} dilewati.
            </p>
            @if(session('import_report'))
                <ul style="margin: 0.5rem 0 0 0; padding-left: 1.25rem; line-height: 1.6;">
                    @foreach(session('import_report') as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
                <p style="margin: 0.5rem 0 0 0;">Perbaiki baris yang bermasalah di file Anda, lalu import ulang hanya baris tersebut.</p>
            @endif
        </div>
    @endif

    <details style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem 1.25rem; margin-bottom: 1.5rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);"
        @if($errors->has('import') || session('import_summary')) open @endif>
        <summary style="font-size: 1rem; font-weight: 600; color: #1f2937; cursor: pointer;">Import Banyak Santri dari Excel (CSV)</summary>

        <div style="margin-top: 1rem; display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.8125rem; color: #4b5563; line-height: 1.6;">
            <ol style="margin: 0; padding-left: 1.25rem;">
                <li>Unduh template, lalu buka di Excel dan <strong>hapus dua baris CONTOH</strong>.</li>
                <li>Isi satu santri per baris. Kolom wajib: <strong>nis, nama, jenis_kelamin</strong> (L atau P). Format tanggal lahir: <code>YYYY-MM-DD</code> atau <code>DD/MM/YYYY</code>.</li>
                <li>Agar angka nol di depan NIS/NISN dan nomor HP tidak hilang, ubah format kolomnya menjadi <strong>Teks</strong> sebelum mengisi.</li>
                <li>Simpan: <em>File &gt; Simpan Sebagai &gt; CSV (Comma/Semicolon delimited)</em>, lalu unggah di bawah ini. Maksimal {{ \App\Support\StudentCsv::MAX_ROWS }} santri per file.</li>
            </ol>

            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <a href="/data-master/santri/template"
                    style="padding: 0.5rem 0.875rem; font-size: 0.8125rem; font-weight: 600; color: #1d4ed8; background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 0.5rem; text-decoration: none;">Unduh Template CSV</a>

                <form method="POST" action="/data-master/santri/import" enctype="multipart/form-data"
                    style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin: 0;">
                    @csrf
                    <input type="file" name="file" accept=".csv,.txt,text/csv" required style="font-size: 0.8125rem;">
                    <button type="submit"
                        style="padding: 0.5rem 0.875rem; font-size: 0.8125rem; font-weight: 600; color: #ffffff; background-color: #16a34a; border: none; border-radius: 0.5rem; cursor: pointer;">Import Santri</button>
                </form>
            </div>
        </div>
    </details>

    <div style="display: grid; grid-template-columns: 340px 1fr; gap: 1.5rem; align-items: start;">
        <!-- Form Input Santri -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">{{ $editData ? 'Edit Data Santri' : 'Tambah Santri Baru' }}</h2>
            <form method="POST" action="{{ $editData ? '/data-master/santri/'.$editId : '/data-master/santri' }}" style="display: flex; flex-direction: column; gap: 0.875rem;">
                @csrf
                @if($editData) @method('PUT') @endif
                
                <div>
                    <label for="nama" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nama Lengkap <span style="color: #dc2626;">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $editData['nama'] ?? '') }}" placeholder="Contoh: Ahmad Rizqi" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    @error('nama')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div>
                        <label for="nis" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">NIS</label>
                        <input id="nis" name="nis" type="text" value="{{ old('nis', $editData['nis'] ?? '') }}" placeholder="Otomatis jika kosong"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                    <div>
                        <label for="nisn" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">NISN</label>
                        <input id="nisn" name="nisn" type="text" value="{{ old('nisn', $editData['nisn'] ?? '') }}" placeholder="Opsional"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                </div>

                <div>
                    <label for="gender" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Jenis Kelamin <span style="color: #dc2626;">*</span></label>
                    <select id="gender" name="gender" style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                        <option value="LAKI_LAKI" @selected(old('gender', $editData['gender_raw'] ?? '') === 'LAKI_LAKI')>Laki-Laki</option>
                        <option value="PEREMPUAN" @selected(old('gender', $editData['gender_raw'] ?? '') === 'PEREMPUAN')>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label for="class_id" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Kelas</label>
                    <select id="class_id" name="class_id" style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff;">
                        <option value="">-- Pilih Kelas (Opsional) --</option>
                        @foreach(($classes ?? []) as $c)
                            <option value="{{ $c['id'] }}" @selected(old('class_id') === $c['id'])>
                                {{ $c['name'] }}{{ !empty($c['academic_year_name']) ? ' (' . $c['academic_year_name'] . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('class_id')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div>
                        <label for="birth_place" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tempat Lahir</label>
                        <input id="birth_place" name="birth_place" type="text" value="{{ old('birth_place', $editData['birth_place'] ?? '') }}" placeholder="Kota Lahir"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                    <div>
                        <label for="birth_date" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Tanggal Lahir</label>
                        <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', $editData['birth_date'] ?? '') }}"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                </div>

                <div>
                    <label for="address" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Alamat</label>
                    <textarea id="address" name="address" rows="2" placeholder="Alamat tempat tinggal santri"
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">{{ old('address', $editData['address'] ?? '') }}</textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div>
                        <label for="parent_name" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nama Orang Tua / Wali</label>
                        <input id="parent_name" name="parent_name" type="text" value="{{ old('parent_name', $editData['parent_name'] ?? '') }}" placeholder="Nama Wali"
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                    <div>
                        <label for="parent_phone" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">No. HP Orang Tua</label>
                        <input id="parent_phone" name="parent_phone" type="text" value="{{ old('parent_phone', $editData['parent_phone'] ?? '') }}" placeholder="0812..."
                            style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    </div>
                </div>

                <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                    <button type="submit" style="flex: 1; padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #2563eb; border: none; border-radius: 0.5rem; cursor: pointer; transition: background 0.2s;">
                        {{ $editData ? 'Perbarui Data' : 'Simpan Data' }}
                    </button>
                    @if($editData)
                        <a href="/data-master/santri" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 500; color: #4b5563; background-color: #f3f4f6; border: 1px solid #d1d5db; border-radius: 0.5rem; text-decoration: none; text-align: center;">Batal</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Santri -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6;">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Daftar Santri ({{ count($santri) }})</h2>
                <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Daftar seluruh santri terdaftar</p>
            </div>

            @if(count($santri) === 0)
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; padding: 3rem 0;">Belum ada data santri. Silakan tambahkan melalui form di sebelah kiri.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem; white-space: nowrap;">
                        <thead>
                            <tr style="background-color: #f9fafb; color: #4b5563; text-transform: uppercase; font-size: 0.6875rem; letter-spacing: 0.05em; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb;">
                                <th style="padding: 0.75rem 0.5rem;">NIS</th>
                                <th style="padding: 0.75rem 0.5rem;">Nama Santri</th>
                                <th style="padding: 0.75rem 0.5rem;">NISN</th>
                                <th style="padding: 0.75rem 0.5rem;">Jenis Kelamin</th>
                                <th style="padding: 0.75rem 0.5rem;">Tempat, Tgl Lahir</th>
                                <th style="padding: 0.75rem 0.5rem;">Alamat</th>
                                <th style="padding: 0.75rem 0.5rem;">Wali / Ortu</th>
                                <th style="padding: 0.75rem 0.5rem;">No. HP</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: center;">Status</th>
                                <th style="padding: 0.75rem 0.5rem; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($santri as $id => $s)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.75rem 0.5rem; font-family: monospace; font-weight: 600; color: #111827;">{{ $s['nis'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; font-weight: 600; color: #111827;">{{ $s['nama'] }}</td>
                                    <td style="padding: 0.75rem 0.5rem; font-family: monospace; color: #6b7280;">{{ $s['nisn'] ?: '-' }}</td>
                                    <td style="padding: 0.75rem 0.5rem;">
                                        @if($s['gender'] === 'Laki-Laki')
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 0.25rem; font-size: 0.6875rem; font-weight: 600; background-color: #dbeafe; color: #1e40af;">Laki-Laki</span>
                                        @else
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 0.25rem; font-size: 0.6875rem; font-weight: 600; background-color: #fce7f3; color: #9d174d;">Perempuan</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem 0.5rem; color: #4b5563;">
                                        @if($s['birth_place'] || $s['birth_date'])
                                            {{ $s['birth_place'] ? $s['birth_place'].', ' : '' }}{{ $s['birth_date'] ?: '-' }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem 0.5rem; color: #4b5563; max-width: 180px; overflow: hidden; text-overflow: ellipsis;" title="{{ $s['address'] }}">{{ $s['address'] ?: '-' }}</td>
                                    <td style="padding: 0.75rem 0.5rem; color: #374151;">{{ $s['parent_name'] ?: '-' }}</td>
                                    <td style="padding: 0.75rem 0.5rem; font-family: monospace; color: #4b5563;">{{ $s['parent_phone'] ?: '-' }}</td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: center;">
                                        @if($s['is_active'])
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #d1fae5; color: #065f46;">Aktif</span>
                                        @else
                                            <span style="display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background-color: #f3f4f6; color: #374151;">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem 0.5rem; text-align: right;">
                                        <a href="/data-master/santri?edit={{ $id }}" style="color: #2563eb; font-weight: 600; text-decoration: none; margin-right: 0.5rem;">Edit</a>
                                        <form method="POST" action="/data-master/santri/{{ $id }}" style="display: inline;" onsubmit="return confirm('Hapus data santri {{ $s['nama'] }}?')">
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