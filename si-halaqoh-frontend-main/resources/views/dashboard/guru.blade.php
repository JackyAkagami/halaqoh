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
        </div>
    @endif
@endsection
