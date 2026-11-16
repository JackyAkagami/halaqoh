<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SI Halaqoh')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900" x-data="{ sidebarOpen: false }">

    <div class="flex items-center justify-between bg-white border-b border-gray-200 px-4 py-3 sticky top-0 z-30 print:hidden">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-green-600 flex items-center justify-center font-bold text-white text-sm">MI</div>
            <div>
                <p class="font-semibold leading-tight">SI Halaqoh</p>
                <p class="text-xs text-gray-500 leading-tight hidden sm:block">Assa'adatul Abadiyah</p>
            </div>
        </div>
        <button @click="sidebarOpen = true" class="p-2 text-gray-600 hover:text-gray-900">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 bg-black/40 z-40 print:hidden"></div>

    <aside
        class="fixed inset-y-0 left-0 w-72 max-w-[85vw] bg-white border-r border-gray-200 flex flex-col p-5 z-50 transform transition-transform duration-200 -translate-x-full print:hidden"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    >
        <div class="flex items-center justify-between mb-8">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-green-600 flex items-center justify-center font-bold text-white text-sm">MI</div>
                <div>
                    <p class="font-semibold leading-tight">SI Halaqoh</p>
                    <p class="text-xs text-gray-500 leading-tight">Assa'adatul Abadiyah</p>
                </div>
            </div>
            <button @click="sidebarOpen = false" class="text-gray-400 hover:text-gray-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="flex flex-col gap-1 flex-1 overflow-y-auto">
            @if($role === 'admin')
                <a href="/dashboard-admin" class="px-4 py-2.5 rounded-lg text-sm font-medium {{ request()->is('dashboard-admin') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Dashboard Utama</a>
                <a href="/data-master/santri" class="px-4 py-2 rounded-lg text-sm {{ request()->is('data-master/santri*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Data Santri</a>
                <a href="/data-master/guru" class="px-4 py-2 rounded-lg text-sm {{ request()->is('data-master/guru*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Data Guru</a>
                <a href="/data-master/kelas" class="px-4 py-2 rounded-lg text-sm {{ request()->is('data-master/kelas*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Data Kelas</a>
                <a href="/data-master/halaqoh" class="px-4 py-2 rounded-lg text-sm {{ request()->is('data-master/halaqoh') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Data Halaqoh</a>
                <a href="/data-master/halaqoh-members" class="px-4 py-2 rounded-lg text-sm {{ request()->is('data-master/halaqoh-members*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Anggota Halaqoh</a>
                <a href="/data-master/materi" class="px-4 py-2 rounded-lg text-sm {{ request()->is('data-master/materi*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Materi Tahfidz</a>
                <a href="/akademik/tahun" class="px-4 py-2 rounded-lg text-sm {{ request()->is('akademik/*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Tahun & Semester</a>
                <a href="/data-master/user" class="px-4 py-2 rounded-lg text-sm {{ request()->is('data-master/user*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Manajemen Pengguna</a>
                <a href="/kepsek/rapor" class="px-4 py-2 rounded-lg text-sm {{ request()->is('kepsek/rapor*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Laporan & Rapor</a>
            @endif

            @if($role === 'guru')
                <a href="/dashboard-guru" class="px-4 py-2.5 rounded-lg text-sm font-medium {{ request()->is('dashboard-guru') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Dashboard Guru</a>
                <a href="/guru/absensi" class="px-4 py-2 rounded-lg text-sm {{ request()->is('guru/absensi*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Absensi Santri</a>
                <a href="/guru/nilai" class="px-4 py-2 rounded-lg text-sm {{ request()->is('guru/nilai*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Penilaian Harian</a>
                <a href="/guru/iqra" class="px-4 py-2 rounded-lg text-sm {{ request()->is('guru/iqra*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Progres Iqra</a>
                <a href="/guru/tahfidz" class="px-4 py-2 rounded-lg text-sm {{ request()->is('guru/tahfidz*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Penilaian Tahfidz</a>
                <a href="/data-master/halaqoh-members" class="px-4 py-2 rounded-lg text-sm {{ request()->is('data-master/halaqoh-members*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Anggota Halaqoh</a>

                <p class="text-xs uppercase text-gray-400 tracking-wide px-4 mt-4 mb-2">Halaqoh Saya</p>
                @foreach($halaqohSaya ?? [] as $h)
                    <div class="flex items-center gap-2 px-4 py-1.5 text-xs text-gray-600">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-600"></span>{{ $h }}
                    </div>
                @endforeach
            @endif

            @if($role === 'kepsek')
                <a href="/dashboard-kepsek" class="px-4 py-2.5 rounded-lg text-sm font-medium {{ request()->is('dashboard-kepsek') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Ringkasan Halaqoh</a>
                <a href="/kepsek/rapor" class="px-4 py-2 rounded-lg text-sm {{ request()->is('kepsek/rapor*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">Rekap Rapor Santri</a>
            @endif
        </nav>

        <div class="flex items-center gap-3 border-t border-gray-200 pt-4 mt-4">
            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-sm font-semibold">{{ $userInitials ?? 'U' }}</div>
            <div class="flex-1">
                <p class="text-sm font-semibold leading-tight">{{ $userName ?? 'User' }}</p>
                <p class="text-xs text-gray-500 leading-tight">{{ $userRoleLabel ?? '' }}</p>
            </div>
            <a href="/login" class="text-gray-400 hover:text-red-500 text-xs">Keluar</a>
        </div>
    </aside>

    <main class="p-5 md:p-8 print:p-0">
        @yield('content')
    </main>

</body>
</html>
