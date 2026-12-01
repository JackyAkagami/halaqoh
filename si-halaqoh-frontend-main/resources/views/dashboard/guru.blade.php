@extends('layouts.dashboard')
@section('title', 'Dasbor Guru')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Assalamualaikum, {{ $userName ?? 'Ustadz / Guru' }}</h1>
            <p class="text-gray-500 mt-1">Dasbor Guru Pembimbing Halaqoh &bull; MI Assa'adatul Abadiyah</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-3 py-1.5 rounded-full text-sm font-medium border border-green-200 bg-green-50 text-green-700">Guru Halaqoh</span>
            <span class="px-3 py-1.5 rounded-full text-sm border border-gray-200 text-gray-600">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
        </div>
    </div>

    <!-- Metrik Statistik Guru (Dapat Diklik) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
        <a href="/data-master/halaqoh-members" class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:border-emerald-500 hover:shadow-md transition block text-left group">
            <p class="text-xs uppercase font-semibold text-gray-400 group-hover:text-emerald-600 tracking-wider transition">Santri Bimbingan Anda &rarr;</p>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-3xl font-extrabold text-emerald-600 group-hover:text-emerald-700">{{ $totalSantriBimbingan ?? 0 }}</span>
                <span class="text-xs text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full font-semibold">Aktif di Halaqoh</span>
            </div>
            <p class="text-xs text-gray-500 mt-2">Lihat daftar santri bimbingan di kelompok Anda</p>
        </a>

        <a href="/guru/absensi" class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:border-blue-500 hover:shadow-md transition block text-left group">
            <p class="text-xs uppercase font-semibold text-gray-400 group-hover:text-blue-600 tracking-wider transition">Kelompok Halaqoh Diampu &rarr;</p>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-3xl font-extrabold text-blue-600 group-hover:text-blue-700">{{ $totalKelompok ?? 0 }}</span>
                <span class="text-xs text-blue-700 bg-blue-50 px-2.5 py-1 rounded-full font-semibold">Kelompok Belajar</span>
            </div>
            <p class="text-xs text-gray-500 mt-2">Kelompok bimbingan Quran yang ditugaskan kepada Anda</p>
        </a>
    </div>

    <!-- Data Guru -->
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm mb-8">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold">Data Guru</h2>
            <a href="/profil" class="text-sm font-medium text-blue-600 hover:underline">Lihat profil &rarr;</a>
        </div>
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div>
                <dt class="text-xs uppercase font-semibold text-gray-400 tracking-wider">Nama</dt>
                <dd class="font-medium mt-1">{{ $profilGuru['nama'] ?? ($userName ?? '-') }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase font-semibold text-gray-400 tracking-wider">Username</dt>
                <dd class="font-medium mt-1">{{ $profilGuru['username'] ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase font-semibold text-gray-400 tracking-wider">NIP</dt>
                <dd class="font-medium mt-1">{{ ($profilGuru['nip'] ?? null) ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase font-semibold text-gray-400 tracking-wider">No. HP</dt>
                <dd class="font-medium mt-1">{{ ($profilGuru['phone'] ?? null) ?: '-' }}</dd>
            </div>
        </dl>
    </div>

    <!-- Data Santri Bimbingan per kelompok -->
    @if(count($kelompokSaya ?? []) > 0)
        <h2 class="text-lg font-semibold mb-3">Data Santri Bimbingan</h2>
        <div class="space-y-4 mb-8">
            @foreach($kelompokSaya as $k)
                <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                        <div>
                            <h3 class="font-semibold">{{ $k['nama'] }} <span class="text-gray-400 font-normal">({{ count($k['santri']) }} santri)</span></h3>
                            @if($k['deskripsi'] !== '')
                                <p class="text-xs text-gray-500 mt-0.5">{{ $k['deskripsi'] }}</p>
                            @endif
                        </div>
                        <div class="flex gap-2 text-xs font-medium">
                            <a href="/guru/absensi?halaqoh_id={{ $k['id'] }}" class="px-3 py-1.5 rounded-lg border border-gray-200 hover:bg-gray-50">Absensi</a>
                            <a href="/guru/nilai?halaqoh_id={{ $k['id'] }}" class="px-3 py-1.5 rounded-lg border border-gray-200 hover:bg-gray-50">Nilai</a>
                        </div>
                    </div>

                    @if(count($k['santri']) === 0)
                        <p class="text-sm text-gray-500">Belum ada santri di kelompok ini. Hubungi Admin untuk menambahkan santri.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="text-gray-500 border-b border-gray-200">
                                        <th class="py-2 font-medium">Nama Santri</th>
                                        <th class="py-2 font-medium">NIS</th>
                                        <th class="py-2 font-medium">Progres Iqra</th>
                                        <th class="py-2 font-medium">Hafalan Terakhir</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($k['santri'] as $s)
                                        <tr>
                                            <td class="py-2.5 font-medium">{{ $s['nama'] }}</td>
                                            <td class="py-2.5 text-gray-500">{{ $s['nis'] }}</td>
                                            <td class="py-2.5 text-gray-600">{{ $s['iqra'] ?? '-' }}</td>
                                            <td class="py-2.5 text-gray-600">{{ $s['tahfidz'] ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if(($totalSantriBimbingan ?? 0) === 0 && ($totalKelompok ?? 0) === 0)
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center mb-8">
            <p class="text-gray-600 font-medium">Anda belum ditugaskan ke kelompok halaqoh mana pun.</p>
            <p class="text-gray-400 text-sm mt-1">Silakan hubungi Admin / Tata Usaha untuk menambahkan Anda ke kelompok halaqoh dan memasukkan santri anggota bimbingan.</p>
        </div>
    @else
        <h2 class="text-lg font-bold text-gray-900 mb-4">Aksi Cepat Guru</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
            <a href="/guru/absensi" class="bg-blue-600 hover:bg-blue-700 text-white rounded-xl p-5 transition shadow-sm">
                <p class="font-semibold text-lg">1. Isi Absensi Pertemuan</p>
                <p class="text-blue-100 text-sm mt-1">Catat kehadiran harian santri halaqoh</p>
            </a>

            <a href="/guru/nilai" class="bg-white border border-gray-200 hover:border-blue-400 rounded-xl p-5 transition shadow-sm">
                <p class="font-semibold text-lg text-gray-900">2. Input Penilaian Harian</p>
                <p class="text-gray-500 text-sm mt-1">Input nilai kelancaran, adab, dan tahsin</p>
            </a>

            <a href="/data-master/halaqoh-members" class="bg-white border border-gray-200 hover:border-blue-400 rounded-xl p-5 transition shadow-sm">
                <p class="font-semibold text-lg text-gray-900">3. Kelola Anggota Halaqoh</p>
                <p class="text-gray-500 text-sm mt-1">Lihat dan atur santri di kelompok Anda</p>
            </a>

            <a href="/guru/iqra" class="bg-white border border-gray-200 hover:border-blue-400 rounded-xl p-5 transition shadow-sm">
                <p class="font-semibold text-lg text-gray-900">4. Catat Progres Iqra</p>
                <p class="text-gray-500 text-sm mt-1">Jilid Iqra dan halaman terakhir tiap santri</p>
            </a>

            <a href="/guru/tahfidz" class="bg-white border border-gray-200 hover:border-blue-400 rounded-xl p-5 transition shadow-sm">
                <p class="font-semibold text-lg text-gray-900">5. Penilaian Tahfidz</p>
                <p class="text-gray-500 text-sm mt-1">Setoran dan nilai hafalan per surah</p>
            </a>
        </div>
    @endif
@endsection
