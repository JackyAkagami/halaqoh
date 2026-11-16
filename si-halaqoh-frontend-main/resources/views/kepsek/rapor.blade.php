@extends('layouts.dashboard')
@section('title', 'Rapor')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Rapor Semester</h1>
            <p class="text-gray-500 mt-1">Rekap nilai dan kehadiran seluruh santri</p>
        </div>
        @if($role === 'admin')<a href="/dashboard-admin" class="text-sm font-medium text-blue-600 hover:underline">&larr; Kembali ke Dasbor Admin</a>@else<a href="/dashboard-kepsek" class="text-sm font-medium text-blue-600 hover:underline">&larr; Kembali ke Dasbor</a>@endif
    </div>

    @if(count($santriList) === 0)
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center">
            <p class="text-gray-500">Data santri belum tersedia.</p>
        </div>
    @else
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-sm text-gray-500 border-b border-gray-200">
                            <th class="py-2 font-medium">Nama Santri</th>
                            <th class="py-2 font-medium hidden sm:table-cell">Kelas</th>
                            <th class="py-2 font-medium hidden sm:table-cell">Halaqoh</th>
                            <th class="py-2 font-medium">Kehadiran</th>
                            <th class="py-2 font-medium">Predikat</th>
                            <th class="py-2 font-medium text-right">Rapor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($santriList as $s)
                            <tr class="text-sm">
                                <td class="py-3 font-medium">{{ $s['nama'] }}</td>
                                <td class="py-3 text-gray-500 hidden sm:table-cell">{{ $s['kelas'] }}</td>
                                <td class="py-3 text-gray-500 hidden sm:table-cell">{{ $s['halaqoh'] }}</td>
                                <td class="py-3 text-gray-500">{{ $s['persenHadir'] !== null ? $s['persenHadir'].'%' : '—' }}</td>
                                <td class="py-3 font-semibold">{{ $s['predikat'] ?? '—' }}</td>
                                <td class="py-3 text-right">
                                    <a href="/kepsek/rapor/{{ $s['id'] }}" class="text-blue-600 font-medium hover:underline">Lihat →</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection


