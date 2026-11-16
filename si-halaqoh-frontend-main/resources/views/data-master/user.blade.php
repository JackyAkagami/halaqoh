@extends('layouts.dashboard')
@section('title', 'Manajemen Pengguna')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Manajemen Pengguna (User)</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Tambah dan kelola akun login sistem (Admin, Guru, Kepala Sekolah)</p>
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

    <div style="display: grid; grid-template-columns: 360px 1fr; gap: 1.5rem; align-items: start;">
        <!-- Form User -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">{{ $editData ? 'Edit Data Pengguna' : 'Tambah Pengguna Baru' }}</h2>
            <form method="POST" action="{{ $editData ? '/data-master/user/'.$editId : '/data-master/user' }}" style="display: flex; flex-direction: column; gap: 0.875rem;" x-data="{ selectedRole: '{{ old('role', $editData['role'] ?? 'GURU') }}' }">
                @csrf
                @if($editData) @method('PUT') @endif
                
                <div>
                    <label for="full_name" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Nama Lengkap <span style="color: #dc2626;">*</span></label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $editData['full_name'] ?? '') }}" placeholder="Contoh: Ahmad Fauzan, S.Pd" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    @error('full_name')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="username" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Username <span style="color: #dc2626;">*</span></label>
                    <input id="username" name="username" type="text" value="{{ old('username', $editData['username'] ?? '') }}" placeholder="Contoh: ustadz_fauzan" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    @error('username')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Email <span style="color: #dc2626;">*</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email', $editData['email'] ?? '') }}" placeholder="Contoh: guru@halaqoh.com" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    @error('email')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Password {{ $editData ? '(Kosongkan jika tidak diubah)' : '*' }}</label>
                    <input id="password" name="password" type="password" placeholder="Minimal 8 karakter" {{ $editData ? '' : 'required' }}
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                    <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Panjang password minimal 8 karakter.</p>
                    @error('password')<p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="role" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem;">Peran (Role) <span style="color: #dc2626;">*</span></label>
                    <select id="role" name="role" x-model="selectedRole" required
                        style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #ffffff;">
                        <option value="GURU">Guru / Pengampu Halaqoh</option>
                        <option value="ADMIN">Admin / Tata Usaha</option>
                        <option value="KEPALA">Kepala Sekolah</option>
                    </select>
                </div>

                @if(!$editData)
                    <div x-show="selectedRole === 'GURU'" style="display: flex; flex-direction: column; gap: 0.75rem; padding: 0.75rem; background-color: #f9fafb; border-radius: 0.5rem; border: 1px dashed #d1d5db;">
                        <p style="margin: 0; font-size: 0.75rem; font-weight: 600; color: #4b5563;">Data Profil Guru (Otomatis):</p>
                        <div>
                            <label style="display: block; font-size: 0.75rem; color: #4b5563;">NIP (opsional):</label>
                            <input name="nip" type="text" placeholder="Otomatis jika kosong" style="width: 100%; box-sizing: border-box; padding: 0.375rem 0.5rem; font-size: 0.8125rem; border: 1px solid #d1d5db; border-radius: 0.375rem;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; color: #4b5563;">No. HP / WhatsApp:</label>
                            <input name="phone" type="text" placeholder="08xxxxxxxxxx" style="width: 100%; box-sizing: border-box; padding: 0.375rem 0.5rem; font-size: 0.8125rem; border: 1px solid #d1d5db; border-radius: 0.375rem;">
                        </div>
                    </div>
                @endif

                <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                    <button type="submit" style="flex: 1; padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #16a34a; border: none; border-radius: 0.5rem; cursor: pointer; transition: background 0.2s;">
                        {{ $editData ? 'Perbarui User' : 'Simpan User' }}
                    </button>
                    @if($editData)
                        <a href="/data-master/user" style="padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 500; color: #4b5563; background-color: #f3f4f6; border: 1px solid #d1d5db; border-radius: 0.5rem; text-decoration: none; text-align: center;">Batal</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel User -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Daftar Pengguna ({{ count($users) }})</h2>
                    <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Semua pengguna yang memiliki akses ke aplikasi</p>
                </div>
            </div>

            @if(count($users) === 0)
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; padding: 3rem 0;">Belum ada data pengguna.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem; white-space: nowrap;">
                        <thead>
                            <tr style="border-bottom: 1px solid #e5e7eb; background-color: #f9fafb;">
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Nama & Username</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Email</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Peran (Role)</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Status</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody style="divide-y divide-gray-100;">
                            @foreach($users as $u)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.75rem;">
                                        <p style="margin: 0; font-weight: 600; color: #111827;">{{ $u['full_name'] }}</p>
                                        <p style="margin: 0; font-size: 0.75rem; color: #6b7280;">@<span>{{ $u['username'] }}</span></p>
                                    </td>
                                    <td style="padding: 0.75rem; color: #4b5563;">{{ $u['email'] }}</td>
                                    <td style="padding: 0.75rem;">
                                        @if($u['role'] === 'ADMIN')
                                            <span style="display: inline-block; padding: 0.2rem 0.5rem; font-size: 0.75rem; font-weight: 600; border-radius: 9999px; background-color: #eff6ff; color: #1d4ed8;">ADMIN</span>
                                        @elseif($u['role'] === 'GURU')
                                            <span style="display: inline-block; padding: 0.2rem 0.5rem; font-size: 0.75rem; font-weight: 600; border-radius: 9999px; background-color: #ecfdf5; color: #047857;">GURU</span>
                                        @else
                                            <span style="display: inline-block; padding: 0.2rem 0.5rem; font-size: 0.75rem; font-weight: 600; border-radius: 9999px; background-color: #fef3c7; color: #b45309;">KEPALA SEKOLAH</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem;">
                                        @if($u['is_active'])
                                            <span style="color: #059669; font-weight: 500;">Aktif</span>
                                        @else
                                            <span style="color: #9ca3af; font-weight: 500;">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.75rem; text-align: right;">
                                        <div style="display: flex; gap: 0.5rem; justify-content: flex-end; align-items: center;">
                                            <a href="/data-master/user?edit={{ $u['id'] }}"
                                                style="color: #2563eb; text-decoration: none; font-weight: 500; font-size: 0.75rem; padding: 0.25rem 0.5rem; border: 1px solid #bfdbfe; border-radius: 0.375rem; background-color: #eff6ff;">Edit</a>
                                            <form method="POST" action="/data-master/user/{{ $u['id'] }}" onsubmit="return confirm('Apakah Anda yakin ingin menonaktifkan pengguna ini?');" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    style="background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.75rem; font-weight: 500; padding: 0.25rem 0.5rem; border-radius: 0.375rem; cursor: pointer;">Hapus</button>
                                            </form>
                                        </div>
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
