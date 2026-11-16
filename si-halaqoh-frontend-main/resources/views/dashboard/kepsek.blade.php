@extends('layouts.dashboard')
@section('title', 'Lihat Data')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Assalamualaikum, {{ $userName ?? "Bapak/Ibu" }}</h1>
            <p class="text-gray-500 mt-1">Data penilaian santri halaqoh MI Assa'adatul Abadiyah</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-3 py-1.5 rounded-full text-sm font-medium border border-green-200 bg-green-50 text-green-700">{{ $userRoleLabel ?? "Kepala Sekolah" }}</span>
            <span class="px-3 py-1.5 rounded-full text-sm border border-gray-200 text-gray-600">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
        </div>
    </div>

    @if(count($ringkasanHalaqoh) === 0)
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center">
            <p class="text-gray-500">Data penilaian santri belum tersedia.</p>
        </div>
    @else
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-4">Data Penilaian per Halaqoh</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-sm text-gray-500 border-b border-gray-200">
                            <th class="py-2 font-medium">Kelompok</th>
                            <th class="py-2 font-medium">Jumlah Santri</th>
                            <th class="py-2 font-medium">Rata-rata Nilai</th>
                            <th class="py-2 font-medium text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($ringkasanHalaqoh as $h)
                            <tr class="text-sm">
                                <td class="py-3 font-medium">{{ $h['halaqoh'] }}</td>
                                <td class="py-3 text-gray-500">{{ $h['jumlahSantri'] }}</td>
                                <td class="py-3 text-gray-500">{{ $h['rataRata'] ?? '—' }}</td>
                                <td class="py-3 text-right">
                                    @if($h['lengkap'])
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Lengkap</span>
                                    @else
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">Belum lengkap</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4 bg-white border border-gray-200 rounded-xl p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold">Rapor Semester Gasal 2026/2027</h2>
                <p class="text-sm text-gray-500">Lihat rapor santri per semester</p>
            </div>
            <a href="/kepsek/rapor" class="px-5 py-3 text-center text-base font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">Lihat Rapor</a>
        </div>
    @endif
@endsection

