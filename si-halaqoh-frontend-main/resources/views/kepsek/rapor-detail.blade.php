@extends('layouts.dashboard')
@section('title', 'Rapor - ' . $santri['nama'])

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 print:hidden">
        <a href="/kepsek/rapor" class="text-sm font-medium text-blue-600 hover:underline">← Kembali ke daftar</a>
        <button onclick="window.print()" class="px-5 py-2.5 text-base font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">Cetak Rapor</button>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-6 sm:p-8 max-w-2xl mx-auto print:border-0">
        <div class="text-center border-b border-gray-200 pb-4 mb-6">
            <h1 class="text-lg font-bold">RAPOR PENILAIAN HALAQOH</h1>
            <p class="text-gray-500 text-sm">MI Assa'adatul Abadiyah</p>
            <p class="text-gray-500 text-sm">Semester Gasal Tahun Ajaran 2026/2027</p>
        </div>

        <div class="grid grid-cols-2 gap-y-2 text-sm mb-6">
            <p class="text-gray-500">Nama Santri</p>
            <p class="font-medium">{{ $santri['nama'] }}</p>
            <p class="text-gray-500">Kelas</p>
            <p class="font-medium">{{ $santri['kelas'] }}</p>
            <p class="text-gray-500">Kelompok Halaqoh</p>
            <p class="font-medium">{{ $santri['halaqoh'] }}</p>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-6">
            <div class="border border-gray-200 rounded-lg p-4 text-center">
                <p class="text-gray-500 text-sm mb-1">Rata-rata Nilai</p>
                <p class="text-3xl font-bold">{{ $santri['rataRata'] ?? '—' }}</p>
                <p class="text-sm text-gray-500 mt-1">Predikat {{ $santri['predikat'] ?? '—' }}</p>
            </div>
            <div class="border border-gray-200 rounded-lg p-4 text-center">
                <p class="text-gray-500 text-sm mb-1">Kehadiran</p>
                <p class="text-3xl font-bold">{{ $santri['persenHadir'] !== null ? $santri['persenHadir'].'%' : '—' }}</p>
                <p class="text-sm text-gray-500 mt-1">{{ $santri['totalHadir'] }} dari {{ $santri['totalPertemuan'] }} pertemuan</p>
            </div>
        </div>

        <div>
            <h2 class="font-semibold text-sm mb-3">Riwayat Penilaian</h2>
            @if(count($santri['riwayatNilai']) === 0)
                <p class="text-gray-500 text-sm">Belum ada nilai tercatat.</p>
            @else
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-gray-500 border-b border-gray-200">
                            <th class="py-2 font-medium">Tanggal</th>
                            <th class="py-2 font-medium">Nilai</th>
                            <th class="py-2 font-medium text-right">Predikat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($santri['riwayatNilai'] as $r)
                            <tr>
                                <td class="py-2 text-gray-500">{{ \Carbon\Carbon::parse($r['tanggal'])->format('d/m/Y') }}</td>
                                <td class="py-2">{{ $r['nilai'] }}</td>
                                <td class="py-2 text-right font-medium">{{ $r['predikat'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="mt-10 flex justify-end text-sm">
            <div class="text-center">
                <p class="text-gray-500 mb-16">Kepala Sekolah</p>
                <p class="font-medium border-t border-gray-400 pt-1">MI Assa'adatul Abadiyah</p>
            </div>
        </div>
    </div>
@endsection
