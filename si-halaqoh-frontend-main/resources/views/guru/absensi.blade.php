@extends('layouts.dashboard')
@section('title', 'Isi Absensi')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Isi Absensi</h1>
            <p class="text-gray-500 mt-1">
                @if($selectedGroup)
                    {{ $selectedGroup['name'] }}
                @else
                    Belum ada kelompok halaqoh
                @endif
            </p>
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

    @if($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 text-red-700 text-sm space-y-1">
            @foreach($errors->all() as $err)
                <p>{{ $err }}</p>
            @endforeach
        </div>
    @endif

    @if(!$selectedGroup)
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center">
            <p class="text-gray-500">Anda belum ditugaskan ke kelompok halaqoh mana pun. Hubungi Admin untuk menambahkan Anda ke kelompok halaqoh.</p>
        </div>
    @else
        @include('partials.halaqoh-selector', [
            'action' => '/guru/absensi',
            'groups' => $groups,
            'selectedId' => $selectedGroup['id'],
            'keep' => ['tanggal' => $tanggal],
        ])

        @if(count($santri) === 0)
            <div class="bg-white border border-gray-200 rounded-xl p-8 text-center">
                <p class="text-gray-500">Belum ada santri di {{ $selectedGroup['name'] }}. Hubungi Admin untuk menambahkan santri ke kelompok ini.</p>
            </div>
        @else
            <form method="POST" action="/guru/absensi" class="space-y-4">
                @csrf
                <input type="hidden" name="halaqoh_id" value="{{ $selectedGroup['id'] }}">

                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <label for="tanggal" class="block text-sm font-medium mb-1.5">Tanggal Pertemuan</label>
                    <input id="tanggal" name="tanggal" type="date" value="{{ $tanggal }}"
                        onchange="(function (el) { var u = new URL(window.location.href); u.searchParams.set('tanggal', el.value); window.location.href = u.toString(); })(this)"
                        class="w-full sm:w-64 px-3 py-2.5 text-base border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    @if(count($statusByStudent) > 0)
                        <p class="mt-2 text-sm text-amber-700">Absensi untuk tanggal ini sudah pernah disimpan. Menyimpan lagi akan memperbarui status yang berubah.</p>
                    @endif
                </div>

                <div class="halaqoh-group bg-white border border-gray-200 rounded-xl p-5" x-data>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                        <h2 class="font-semibold">{{ $selectedGroup['name'] }} <span class="text-gray-400 font-normal">({{ count($santri) }} santri)</span></h2>
                        <div class="flex gap-2">
                            <button type="button"
                                @click="$el.closest('.halaqoh-group').querySelectorAll('select[data-status]').forEach(el => { el.value = 'HADIR'; el.dispatchEvent(new Event('change')); })"
                                class="px-3 py-1.5 text-sm rounded-lg border border-blue-300 text-blue-600 hover:bg-blue-50">Tandai semua hadir</button>
                            <button type="button"
                                @click="$el.closest('.halaqoh-group').querySelectorAll('select[data-status]').forEach(el => { el.value = 'TANPA_KETERANGAN'; el.dispatchEvent(new Event('change')); })"
                                class="px-3 py-1.5 text-sm rounded-lg border border-blue-300 text-blue-600 hover:bg-blue-50">Tandai semua absen</button>
                        </div>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @foreach($santri as $s)
                            @php $current = $statusByStudent[$s['student_id']] ?? 'HADIR'; @endphp
                            <div class="py-3 flex items-center justify-between gap-3" x-data="{ s: '{{ $current }}' }">
                                <div>
                                    <p class="font-medium">{{ $s['nama'] }}</p>
                                    <p class="text-sm text-gray-500">NIS: {{ $s['nis'] }}</p>
                                </div>
                                <select name="status[{{ $s['student_id'] }}]" x-model="s" data-status
                                    :class="{
                                        'border-emerald-400 bg-emerald-50 text-emerald-700': s === 'HADIR',
                                        'border-blue-400 bg-blue-50 text-blue-700': s === 'IZIN',
                                        'border-amber-400 bg-amber-50 text-amber-700': s === 'SAKIT',
                                        'border-red-400 bg-red-50 text-red-700': s === 'TANPA_KETERANGAN'
                                    }"
                                    class="px-3 py-2 text-sm font-medium border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                                    @foreach(\App\Support\Labels::ATTENDANCE_STATUSES as $opt)
                                        <option value="{{ $opt }}">{{ \App\Support\Labels::attendanceStatus($opt) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="w-full sm:w-auto px-6 py-3 text-base font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">Simpan Absensi</button>
            </form>
        @endif

        @if(count($riwayat) > 0)
            <div class="mt-8 bg-white border border-gray-200 rounded-xl p-5">
                <h2 class="font-semibold mb-4">Riwayat Absensi {{ $selectedGroup['name'] }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="text-sm text-gray-500 border-b border-gray-200">
                                <th class="py-2 font-medium">Tanggal</th>
                                <th class="py-2 font-medium">Nama Santri</th>
                                <th class="py-2 font-medium text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($riwayat as $r)
                                <tr class="text-sm">
                                    <td class="py-3 text-gray-500">{{ \Carbon\Carbon::parse($r['tanggal'])->format('d/m/Y') }}</td>
                                    <td class="py-3 font-medium">{{ $r['nama'] }}</td>
                                    <td class="py-3 text-right">
                                        @php
                                            $badge = match ($r['status']) {
                                                'HADIR' => 'bg-emerald-50 text-emerald-700',
                                                'IZIN' => 'bg-blue-50 text-blue-700',
                                                'SAKIT' => 'bg-amber-50 text-amber-700',
                                                default => 'bg-red-50 text-red-700',
                                            };
                                        @endphp
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $badge }}">{{ \App\Support\Labels::attendanceStatus($r['status']) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
@endsection
