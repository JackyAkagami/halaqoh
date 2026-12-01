@extends('layouts.dashboard')
@section('title', 'Profil Saya')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Profil Saya</h1>
            <p class="text-gray-500 mt-1">Data diri akun yang sedang digunakan</p>
        </div>
        <a href="{{ $dashboardUrl }}" class="text-sm font-medium text-blue-600 hover:underline">← Kembali ke Dasbor</a>
    </div>

    <div class="max-w-2xl space-y-4">
        <div class="bg-white border border-gray-200 rounded-xl p-6">
            <div class="flex items-center gap-4 pb-5 mb-5 border-b border-gray-100">
                <div class="w-16 h-16 shrink-0 rounded-full bg-green-600 flex items-center justify-center text-xl font-bold text-white">{{ $userInitials }}</div>
                <div class="min-w-0">
                    <p class="text-lg font-bold truncate">{{ $profil['nama'] }}</p>
                    <p class="text-sm text-gray-500">{{ $userRoleLabel }}</p>
                </div>
                <span class="ml-auto px-2.5 py-1 rounded-full text-xs font-semibold {{ $profil['aktif'] ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                    {{ $profil['aktif'] ? 'Akun aktif' : 'Akun nonaktif' }}
                </span>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-[10rem_1fr] gap-y-3 text-sm">
                <dt class="text-gray-500">Nama Lengkap</dt>
                <dd class="font-medium">{{ $profil['nama'] }}</dd>

                <dt class="text-gray-500">Username</dt>
                <dd class="font-medium">{{ $profil['username'] }}</dd>

                <dt class="text-gray-500">Email</dt>
                <dd class="font-medium break-all">{{ $profil['email'] }}</dd>

                <dt class="text-gray-500">Peran</dt>
                <dd class="font-medium">{{ $userRoleLabel }}</dd>

                @if($profil['role'] === 'GURU')
                    <dt class="text-gray-500">NIP</dt>
                    <dd class="font-medium">{{ $profil['nip'] ?: '-' }}</dd>

                    <dt class="text-gray-500">No. HP</dt>
                    <dd class="font-medium">{{ $profil['phone'] ?: '-' }}</dd>
                @endif
            </dl>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 text-sm text-gray-500">
            <p class="font-semibold text-gray-700 mb-1">Foto profil dan ganti password</p>
            <p>Kedua fitur ini akan tersedia setelah dukungan di server (backend) siap. Sementara itu, untuk mengganti password, hubungi Admin.</p>
        </div>
    </div>
@endsection
