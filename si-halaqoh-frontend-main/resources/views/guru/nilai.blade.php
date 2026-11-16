@extends('layouts.dashboard')
@section('title', 'Input Nilai')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Input Nilai</h1>
            <p class="text-gray-500 mt-1">Halaqoh 1 dan Halaqoh 3</p>
        </div>
        <a href="/dashboard-guru" class="text-sm font-medium text-blue-600 hover:underline">← Kembali ke Dasbor</a>
    </div>

    @if(session('sukses'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition.opacity
            class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm flex items-center justify-between gap-3">
            <span>{{ session('sukses') }}</span>
            <button @click="show = false" class="text-emerald-700 hover:text-emerald-900 text-lg leading-none">&times;</button>
        </div>
    @endif

    @php
        $adaSantri = collect($santriPerHalaqoh)->flatten(1)->count() > 0;
    @endphp

    @if(!$adaSantri)
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center">
            <p class="text-gray-500">Data santri belum tersedia untuk Halaqoh 1 dan Halaqoh 3. Hubungi Admin untuk menambahkan data santri.</p>
        </div>
    @else
        <form method="POST" action="/guru/nilai" class="space-y-4">
            @csrf

            @foreach($santriPerHalaqoh as $halaqoh => $santriList)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <h2 class="font-semibold mb-4">{{ $halaqoh }} <span class="text-gray-400 font-normal">({{ count($santriList) }} santri)</span></h2>

                    @if(count($santriList) === 0)
                        <p class="text-gray-500 text-sm">Belum ada santri di kelompok ini.</p>
                    @else
                        <div class="divide-y divide-gray-100">
                            @foreach($santriList as $s)
                                <div class="py-3 flex items-center justify-between gap-4">
                                    <div>
                                        <p class="font-medium">{{ $s['nama'] }}</p>
                                        <p class="text-sm text-gray-500">{{ $s['kelas'] }}</p>
                                    </div>
                                    <input type="number" name="nilai[{{ $s['nama'] }}]" min="0" max="100" placeholder="0-100"
                                        class="w-24 px-3 py-2 text-base border border-gray-300 rounded-lg text-center focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            <p class="text-sm text-gray-500">Rubrik: A 92–100, B 83–91, C 75–82, D di bawah 75. Kosongkan kolom santri yang belum mau dinilai hari ini.</p>

            <button type="submit" class="w-full sm:w-auto px-6 py-3 text-base font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">Simpan Nilai</button>
        </form>
    @endif

    @if(count($riwayat) > 0)
        <div class="mt-8 bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-4">Riwayat Nilai Tersimpan</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-sm text-gray-500 border-b border-gray-200">
                            <th class="py-2 font-medium">Tanggal</th>
                            <th class="py-2 font-medium">Nama Santri</th>
                            <th class="py-2 font-medium">Nilai</th>
                            <th class="py-2 font-medium text-right">Predikat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach(array_reverse($riwayat) as $r)
                            <tr class="text-sm">
                                <td class="py-3 text-gray-500">{{ \Carbon\Carbon::parse($r['tanggal'])->format('d/m/Y') }}</td>
                                <td class="py-3 font-medium">{{ $r['nama'] }}</td>
                                <td class="py-3 text-gray-500">{{ $r['nilai'] }}</td>
                                <td class="py-3 text-right font-semibold">{{ $r['predikat'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
