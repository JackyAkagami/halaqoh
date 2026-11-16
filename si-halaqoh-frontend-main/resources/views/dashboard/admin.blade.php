@extends('layouts.dashboard')
@section('title', 'Dasbor Administrator')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Assalamualaikum, {{ $userName ?? 'Administrator' }}</h1>
            <p class="text-gray-500 mt-1">Sistem Informasi Halaqoh MI Assa'adatul Abadiyah &bull; Database PostgreSQL Aktif</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-3 py-1.5 rounded-full text-sm font-medium border border-green-200 bg-green-50 text-green-700">Admin / Tata Usaha</span>
            <span class="px-3 py-1.5 rounded-full text-sm border border-gray-200 text-gray-600">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
        </div>
    </div>

    <!-- Metrik Statistik Aktual dari PostgreSQL (Dapat Diklik) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <a href="/data-master/santri" class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:border-emerald-500 hover:shadow-md transition group block text-left">
            <p class="text-xs uppercase font-semibold text-gray-400 group-hover:text-emerald-600 tracking-wider transition">Total Santri &rarr;</p>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-3xl font-extrabold text-gray-900 group-hover:text-emerald-700">{{ $stats['santri'] ?? 0 }}</span>
                <span class="text-xs text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full font-medium">Terdaftar</span>
            </div>
        </a>

        <a href="/data-master/guru" class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:border-blue-500 hover:shadow-md transition group block text-left">
            <p class="text-xs uppercase font-semibold text-gray-400 group-hover:text-blue-600 tracking-wider transition">Total Guru &rarr;</p>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-3xl font-extrabold text-blue-600 group-hover:text-blue-700">{{ $stats['guru'] ?? 0 }}</span>
                <span class="text-xs text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full font-medium">Pengampu</span>
            </div>
        </a>

        <a href="/data-master/halaqoh" class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:border-amber-500 hover:shadow-md transition group block text-left">
            <p class="text-xs uppercase font-semibold text-gray-400 group-hover:text-amber-600 tracking-wider transition">Kelompok Halaqoh &rarr;</p>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-3xl font-extrabold text-amber-600 group-hover:text-amber-700">{{ $stats['halaqoh'] ?? 0 }}</span>
                <span class="text-xs text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full font-medium">Kelompok</span>
            </div>
        </a>

        <a href="/data-master/kelas" class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:border-purple-500 hover:shadow-md transition group block text-left">
            <p class="text-xs uppercase font-semibold text-gray-400 group-hover:text-purple-600 tracking-wider transition">Total Kelas &rarr;</p>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-3xl font-extrabold text-purple-600 group-hover:text-purple-700">{{ $stats['kelas'] ?? 0 }}</span>
                <span class="text-xs text-purple-600 bg-purple-50 px-2 py-0.5 rounded-full font-medium">Ruang Kelas</span>
            </div>
        </a>
    </div>

    <h2 class="text-lg font-bold text-gray-900 mb-4">Navigasi Modul Master & Operasional</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <a href="/data-master/santri" class="bg-white border border-gray-200 hover:border-green-400 hover:shadow-sm rounded-xl p-5 transition">
            <p class="font-semibold text-base text-gray-900">1. Data Santri</p>
            <p class="text-gray-500 text-sm mt-1">NIS, biodata lengkap, dan status aktif santri</p>
        </a>

        <a href="/data-master/guru" class="bg-white border border-gray-200 hover:border-green-400 hover:shadow-sm rounded-xl p-5 transition">
            <p class="font-semibold text-base text-gray-900">2. Data Guru</p>
            <p class="text-gray-500 text-sm mt-1">NIP, nomor kontak guru, dan wali kelas</p>
        </a>

        <a href="/data-master/kelas" class="bg-white border border-gray-200 hover:border-green-400 hover:shadow-sm rounded-xl p-5 transition">
            <p class="font-semibold text-base text-gray-900">3. Data Kelas</p>
            <p class="text-gray-500 text-sm mt-1">Manajemen kelas dan penempatan wali kelas</p>
        </a>

        <a href="/data-master/halaqoh" class="bg-white border border-gray-200 hover:border-green-400 hover:shadow-sm rounded-xl p-5 transition">
            <p class="font-semibold text-base text-gray-900">4. Data Halaqoh</p>
            <p class="text-gray-500 text-sm mt-1">Kelompok belajar Quran & pembimbing</p>
        </a>

        <a href="/data-master/halaqoh-members" class="bg-white border border-gray-200 hover:border-green-400 hover:shadow-sm rounded-xl p-5 transition">
            <p class="font-semibold text-base text-emerald-700">5. Anggota Halaqoh</p>
            <p class="text-gray-500 text-sm mt-1">Alokasi & penempatan santri ke dalam kelompok</p>
        </a>

        <a href="/data-master/materi" class="bg-white border border-gray-200 hover:border-green-400 hover:shadow-sm rounded-xl p-5 transition">
            <p class="font-semibold text-base text-gray-900">6. Data Materi Tahfidz</p>
            <p class="text-gray-500 text-sm mt-1">Kurikulum surah & target ayat tahfidz</p>
        </a>

        <a href="/akademik/tahun" class="bg-white border border-gray-200 hover:border-green-400 hover:shadow-sm rounded-xl p-5 transition">
            <p class="font-semibold text-base text-gray-900">7. Tahun Akademik & Semester</p>
            <p class="text-gray-500 text-sm mt-1">Tahun ajaran aktif dan pembagian semester</p>
        </a>

        <a href="/data-master/user" class="bg-white border border-gray-200 hover:border-green-400 hover:shadow-sm rounded-xl p-5 transition">
            <p class="font-semibold text-base text-gray-900">8. Manajemen Pengguna (User)</p>
            <p class="text-gray-500 text-sm mt-1">Kelola akun login Admin, Guru, & Kepala Sekolah</p>
        </a>

        <a href="/kepsek/rapor" class="bg-white border border-gray-200 hover:border-green-400 hover:shadow-sm rounded-xl p-5 transition">
            <p class="font-semibold text-base text-gray-900">9. Laporan & Rapor</p>
            <p class="text-gray-500 text-sm mt-1">Rekap nilai, progres bacaan, dan cetak rapor</p>
        </a>
    </div>
@endsection
