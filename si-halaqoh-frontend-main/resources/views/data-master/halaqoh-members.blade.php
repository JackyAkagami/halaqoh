@extends('layouts.dashboard')
@section('title', 'Anggota Kelompok Halaqoh')

@section('content')
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #111827; margin: 0;">Anggota Kelompok Halaqoh</h1>
                <p style="font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0;">Alokasikan dan kelola santri yang dibimbing dalam kelompok halaqoh</p>
            </div>
            <a href="{{ $role === 'guru' ? '/dashboard-guru' : ($role === 'kepsek' ? '/dashboard-kepsek' : '/dashboard-admin') }}" style="font-size: 0.875rem; font-weight: 500; color: #2563eb; text-decoration: none;">&larr; Kembali ke Dasbor</a>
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

    <!-- Pilih Kelompok Halaqoh -->
    <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 1rem; flex: 1; min-width: 280px;">
            <label for="pilihHalaqoh" style="font-size: 0.875rem; font-weight: 600; color: #374151; white-space: nowrap;">Pilih Kelompok Halaqoh:</label>
            <select id="pilihHalaqoh" onchange="window.location.href='/data-master/halaqoh-members?halaqoh_id=' + this.value"
                style="padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; flex: 1; max-width: 400px; background-color: #fff;">
                @foreach($halaqohList as $h)
                    <option value="{{ $h['id'] }}" @selected($selectedHalaqohId === $h['id'])>{{ $h['name'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 340px 1fr; gap: 1.5rem; align-items: start;">
        <!-- Form Tambah Anggota -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0;">Tambah Santri ke Halaqoh</h2>
            
            @if(count($availableStudents) === 0)
                <p style="font-size: 0.8125rem; color: #6b7280; line-height: 1.5;">Tidak ada santri yang tersedia: semua santri sudah punya kelompok halaqoh pada semester ini, atau belum ada data santri.</p>
            @else
                <form method="POST" action="/data-master/halaqoh-members" style="display: flex; flex-direction: column; gap: 0.875rem;">
                    @csrf
                    <input type="hidden" name="halaqoh_id" value="{{ $selectedHalaqohId }}">

                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 600; color: #374151; margin-bottom: 0.5rem;">Pilih Santri yang Tersedia:</label>
                        <div style="max-height: 280px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.5rem; display: flex; flex-direction: column; gap: 0.375rem;">
                            @foreach($availableStudents as $s)
                                <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.375rem 0.5rem; border-radius: 0.375rem; cursor: pointer; hover:background-color: #f9fafb; font-size: 0.8125rem;">
                                    <input type="checkbox" name="student_ids[]" value="{{ $s['id'] }}" style="width: 1rem; height: 1rem; accent-color: #16a34a;">
                                    <div>
                                        <p style="margin: 0; font-weight: 600; color: #111827;">{{ $s['nama'] }}</p>
                                        <p style="margin: 0; font-size: 0.75rem; color: #6b7280;">NIS: {{ $s['nis'] }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" style="width: 100%; padding: 0.625rem 1rem; font-size: 0.875rem; font-weight: 600; color: #ffffff; background-color: #16a34a; border: none; border-radius: 0.5rem; cursor: pointer; margin-top: 0.5rem;">
                        + Masukkan ke Halaqoh
                    </button>
                </form>
            @endif

            @if(count($assignedElsewhere ?? []) > 0)
                <details style="margin-top: 1rem; border-top: 1px solid #f3f4f6; padding-top: 0.75rem;">
                    <summary style="font-size: 0.8125rem; font-weight: 600; color: #6b7280; cursor: pointer;">
                        Sudah di kelompok lain ({{ count($assignedElsewhere) }})
                    </summary>
                    <p style="font-size: 0.75rem; color: #6b7280; line-height: 1.5; margin: 0.5rem 0;">
                        Satu santri hanya boleh di satu kelompok per semester. Untuk memindahkan, keluarkan dulu dari kelompok asalnya.
                    </p>
                    <ul style="margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 0.25rem;">
                        @foreach($assignedElsewhere as $s)
                            <li style="font-size: 0.8125rem; color: #4b5563;">
                                {{ $s['nama'] }} <span style="color: #9ca3af;">&middot; {{ $s['halaqoh'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </div>

        <!-- Tabel Anggota Terdaftar -->
        <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); overflow: hidden;">
            <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f3f4f6; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h2 style="font-size: 1.125rem; font-weight: 600; color: #1f2937; margin: 0;">Santri Anggota ({{ count($members) }})</h2>
                    <p style="font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 0;">Santri yang aktif belajar di kelompok ini</p>
                </div>
            </div>

            @if(count($members) === 0)
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; padding: 3rem 0;">Belum ada santri di kelompok halaqoh ini. Silakan centang dan tambahkan santri melalui form di sebelah kiri.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem; white-space: nowrap;">
                        <thead>
                            <tr style="border-bottom: 1px solid #e5e7eb; background-color: #f9fafb;">
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">NIS</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Nama Santri</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563;">Tanggal Masuk</th>
                                <th style="padding: 0.625rem 0.75rem; font-weight: 600; color: #4b5563; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($members as $m)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 0.75rem; font-family: monospace; font-weight: 600; color: #111827;">{{ $m['nis'] }}</td>
                                    <td style="padding: 0.75rem; font-weight: 600; color: #111827;">{{ $m['nama'] }}</td>
                                    <td style="padding: 0.75rem; color: #6b7280;">{{ substr($m['joined_at'], 0, 10) }}</td>
                                    <td style="padding: 0.75rem; text-align: right;">
                                        <form method="POST" action="/data-master/halaqoh-members/{{ $selectedHalaqohId }}/{{ $m['student_id'] }}" onsubmit="return confirm('Keluarkan santri {{ $m['nama'] }} dari kelompok ini?');" style="margin: 0; display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                style="background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.75rem; font-weight: 500; padding: 0.25rem 0.5rem; border-radius: 0.375rem; cursor: pointer;">Keluarkan</button>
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
