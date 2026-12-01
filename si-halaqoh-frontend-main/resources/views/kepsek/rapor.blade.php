@extends('layouts.dashboard')
@section('title', 'Rapor')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Rapor Semester</h1>
            <p class="text-gray-500 mt-1">Hasil ujian kenaikan level halaqoh (munaqosyah) per halaqoh</p>
        </div>
        @if($role === 'admin')<a href="/dashboard-admin" class="text-sm font-medium text-blue-600 hover:underline">&larr; Kembali ke Dasbor Admin</a>@else<a href="/dashboard-kepsek" class="text-sm font-medium text-blue-600 hover:underline">&larr; Kembali ke Dasbor</a>@endif
    </div>

    <form method="GET" action="/kepsek/rapor" class="bg-white border border-gray-200 rounded-xl p-5 mb-5 flex flex-col sm:flex-row gap-4">
        <div>
            <label for="semester_id" class="block text-sm font-medium mb-1.5">Semester</label>
            <select id="semester_id" name="semester_id"
                onchange="this.form.elements['halaqoh_id'].disabled = true; this.form.submit()"
                class="w-full sm:w-64 px-3 py-2.5 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-500">
                @foreach($semesters as $s)
                    <option value="{{ $s['id'] }}" @selected($s['id'] === $semesterId)>{{ $s['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="halaqoh_id" class="block text-sm font-medium mb-1.5">Halaqoh</label>
            <select id="halaqoh_id" name="halaqoh_id" onchange="this.form.submit()"
                class="w-full sm:w-64 px-3 py-2.5 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-500">
                @foreach($groups as $g)
                    <option value="{{ $g['id'] }}" @selected(($selectedGroup['id'] ?? null) === $g['id'])>{{ $g['name'] }}@if(($g['is_active'] ?? true) === false) (nonaktif)@endif</option>
                @endforeach
            </select>
        </div>
        <noscript><button type="submit" class="self-end px-4 py-2.5 border border-gray-300 rounded-lg">Tampilkan</button></noscript>
    </form>

    @if(!$selectedGroup)
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center">
            <p class="text-gray-500">Belum ada halaqoh pada semester ini.</p>
        </div>
    @elseif(count($santriList) === 0)
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center">
            <p class="text-gray-500">Belum ada santri di {{ $selectedGroup['name'] }}.</p>
        </div>
    @else
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-4">{{ $selectedGroup['name'] }} <span class="text-gray-400 font-normal">({{ count($santriList) }} santri)</span></h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-sm text-gray-500 border-b border-gray-200">
                            <th class="py-2 font-medium">No</th>
                            <th class="py-2 font-medium">Nama Santri</th>
                            <th class="py-2 font-medium hidden sm:table-cell">NIS</th>
                            <th class="py-2 font-medium hidden sm:table-cell">Kelas</th>
                            <th class="py-2 font-medium">Jumlah Nilai</th>
                            <th class="py-2 font-medium">Predikat</th>
                            <th class="py-2 font-medium text-right">Rapor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($santriList as $i => $s)
                            <tr class="text-sm">
                                <td class="py-3 text-gray-500">{{ $i + 1 }}</td>
                                <td class="py-3 font-medium">{{ $s['nama'] }}</td>
                                <td class="py-3 text-gray-500 hidden sm:table-cell">{{ $s['nis'] }}</td>
                                <td class="py-3 text-gray-500 hidden sm:table-cell">{{ $s['kelas'] }}</td>
                                <td class="py-3 font-semibold">{{ $s['jumlah'] !== null ? \App\Support\Munaqosyah::angka($s['jumlah']) : '-' }}</td>
                                <td class="py-3">
                                    @if($s['indeks'] !== null)
                                        @php
                                            $badge = match ($s['indeks']) {
                                                0 => 'bg-emerald-50 text-emerald-700',
                                                1 => 'bg-blue-50 text-blue-700',
                                                2 => 'bg-amber-50 text-amber-700',
                                                default => 'bg-red-50 text-red-700',
                                            };
                                        @endphp
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $badge }}">{{ $keputusan[$s['indeks']]['predikat'] }}</span>
                                    @else
                                        <span class="text-gray-400" title="Nilai kelima aspek belum lengkap">-</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <a href="/kepsek/rapor/{{ $s['id'] }}?semester_id={{ $semesterId }}&halaqoh_id={{ $selectedGroup['id'] }}" class="text-blue-600 font-medium hover:underline">Lihat &rarr;</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($dipotong)
                <p class="mt-3 text-sm text-amber-700">Nilai hanya dihitung untuk {{ $batasHitung }} santri pertama agar halaman tetap cepat. Buka "Lihat" untuk santri lainnya.</p>
            @endif

            <p class="mt-4 text-xs text-gray-500">
                Predikat:
                @foreach($keputusan as $k)
                    {{ $k['predikat'] }} ({{ $k['rentang'] }})@if(!$loop->last), @endif
                @endforeach
                . Tanda "-" berarti nilai kelima aspek belum lengkap.
            </p>
        </div>
    @endif
@endsection
