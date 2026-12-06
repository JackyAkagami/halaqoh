@extends('layouts.dashboard')
@section('title', 'Input Nilai')

@section('content')
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Input Nilai</h1>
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
            'action' => '/guru/nilai',
            'groups' => $groups,
            'selectedId' => $selectedGroup['id'],
            'keep' => ['category_id' => $selectedCategory['id'] ?? null],
        ])

        <div class="mb-4 px-4 py-3 rounded-lg bg-blue-50 text-blue-800 text-sm">
            <p>Halaman ini untuk nilai per jenis penilaian. Untuk mencatat <strong>progres bacaan</strong> (jilid Iqra dan halaman terakhir) atau <strong>setoran hafalan</strong> per surah, gunakan:</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <a href="/guru/iqra?halaqoh_id={{ $selectedGroup['id'] }}" class="px-3 py-1.5 rounded-lg bg-white border border-blue-200 font-medium hover:bg-blue-100">Progres Iqra</a>
                <a href="/guru/tahfidz?halaqoh_id={{ $selectedGroup['id'] }}" class="px-3 py-1.5 rounded-lg bg-white border border-blue-200 font-medium hover:bg-blue-100">Penilaian Tahfidz</a>
            </div>
        </div>

        @if(count($santri) === 0)
            <div class="bg-white border border-gray-200 rounded-xl p-8 text-center">
                <p class="text-gray-500">Belum ada santri di {{ $selectedGroup['name'] }}. Hubungi Admin untuk menambahkan santri ke kelompok ini.</p>
            </div>
        @elseif(!$selectedCategory)
            <div class="bg-white border border-gray-200 rounded-xl p-8 text-center">
                <p class="text-gray-500">Belum ada jenis penilaian aktif. Hubungi Admin untuk menambahkannya.</p>
            </div>
        @else
            {{-- Guru penguji: dikirim bersama form simpan lewat atribut form="form-nilai" (select ini sengaja
                 diletakkan di bagian atas, di luar elemen form simpan). --}}
            <div class="bg-white border border-gray-200 rounded-xl p-5 mb-4">
                <label for="penguji_id" class="block text-sm font-medium mb-1.5">Guru Penguji</label>
                @if(count($pengujiOpsi) > 0)
                    <select id="penguji_id" name="penguji_id" form="form-nilai" required
                        class="w-full sm:w-72 px-3 py-2.5 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        @foreach($pengujiOpsi as $idGuru => $namaGuru)
                            <option value="{{ $idGuru }}" @selected($idGuru === $pengujiDefault)>{{ $namaGuru }}</option>
                        @endforeach
                    </select>
                    <p class="mt-2 text-sm text-gray-500">Nama penguji dicatat pada setiap nilai yang disimpan dan tampil di rapor.</p>
                    @if($pengujiTerbatas)
                        <p class="mt-1 text-sm text-amber-700">Daftar semua guru hanya dapat dimuat oleh akun Admin atau Kepala Sekolah, jadi di sini hanya guru pembimbing halaqoh ini yang tersedia.</p>
                    @endif
                @else
                    <p class="text-sm text-red-600">Daftar guru tidak dapat dimuat, sehingga nilai belum bisa disimpan. Hubungi Admin.</p>
                @endif
            </div>

            {{-- Pemilih jenis penilaian: form GET tersendiri (sama seperti pemilih halaqoh), sehingga ganti jenis
                 selalu memuat ulang halaman dengan data jenis itu, dan tidak ikut terkirim saat menyimpan nilai. --}}
            <form method="GET" action="/guru/nilai" class="bg-white border border-gray-200 rounded-xl p-5 mb-4">
                <input type="hidden" name="halaqoh_id" value="{{ $selectedGroup['id'] }}">
                <label for="category_id" class="block text-sm font-medium mb-1.5">Jenis Penilaian</label>
                <select id="category_id" name="category_id" onchange="(function (f) { var p = document.getElementById('penguji_id'); if (p) { var h = document.createElement('input'); h.type = 'hidden'; h.name = 'penguji_id'; h.value = p.value; f.appendChild(h); } f.submit(); })(this.form)"
                    class="w-full sm:w-72 px-3 py-2.5 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    @foreach($categories as $c)
                        <option value="{{ $c['id'] }}" @selected($c['id'] === $selectedCategory['id'])>{{ $c['name'] }}@if((float) ($c['max_score'] ?? 100) !== 100.0) (maks {{ rtrim(rtrim(number_format((float) $c['max_score'], 2, '.', ''), '0'), '.') }})@endif</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="mt-2 px-3 py-2 text-sm border border-gray-300 rounded-lg">Tampilkan</button></noscript>
                <p class="mt-2 text-sm text-gray-500">Setiap santri punya satu nilai per jenis penilaian per semester. Menyimpan ulang akan memperbarui nilai sebelumnya.@if($maxScore != 100) Nilai maksimal jenis ini: <strong>{{ $maxScore }}</strong>.@endif</p>
            </form>

            <form id="form-nilai" method="POST" action="/guru/nilai" autocomplete="off" class="space-y-4">
                @csrf
                <input type="hidden" name="halaqoh_id" value="{{ $selectedGroup['id'] }}">
                <input type="hidden" name="assessment_category_id" value="{{ $selectedCategory['id'] }}">

                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <h2 class="font-semibold mb-4">{{ $selectedGroup['name'] }} <span class="text-gray-400 font-normal">({{ count($santri) }} santri)</span> <span class="text-green-700 font-semibold">&middot; Nilai {{ $selectedCategory['name'] }}</span></h2>

                    <div class="divide-y divide-gray-100">
                        @foreach($santri as $s)
                            <div class="py-3 flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="font-medium">{{ $s['nama'] }}</p>
                                    <p class="text-sm text-gray-500">NIS: {{ $s['nis'] }}</p>
                                    <div class="mt-1 flex flex-col gap-0.5 text-xs">
                                        @if($s['iqra'])
                                            <span class="text-emerald-700">Iqra: {{ $s['iqra'] }}</span>
                                        @endif
                                        @if($s['tahfidz'])
                                            <span class="text-indigo-700">Hafalan terakhir: {{ $s['tahfidz'] }}</span>
                                        @endif
                                        @if(!$s['iqra'] && !$s['tahfidz'])
                                            <span class="text-gray-400">Belum ada catatan progres Iqra atau hafalan</span>
                                        @endif
                                    </div>
                                </div>
                                <input type="number" name="nilai[{{ $s['student_id'] }}]" min="0" max="{{ $maxScore }}" placeholder="0-{{ $maxScore }}" autocomplete="off"
                                    value="{{ old('nilai.' . $s['student_id'], $s['skor'] !== null ? (int) round($s['skor']) : '') }}"
                                    class="w-24 shrink-0 px-3 py-2 text-base border border-gray-300 rounded-lg text-center focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                            </div>
                        @endforeach
                    </div>
                </div>

                <p class="text-sm text-gray-500">Rubrik: A 92–100, B 83–91, C 75–82, D di bawah 75{{ $maxScore != 100 ? ' (dihitung dari persentase terhadap nilai maksimal ' . $maxScore . ')' : '' }}. Kosongkan kolom santri yang belum mau dinilai hari ini.</p>

                <button type="submit" class="w-full sm:w-auto px-6 py-3 text-base font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">Simpan Nilai</button>
            </form>
        @endif

        @php
            $urlRiwayat = '/guru/nilai?' . http_build_query(array_filter(['halaqoh_id' => $selectedGroup['id'], 'category_id' => $selectedCategory['id'] ?? null]));
        @endphp
        <div class="mt-8 bg-white border border-gray-200 rounded-xl p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <h2 class="font-semibold">Riwayat Nilai {{ $selectedGroup['name'] }}@if(!$semuaJenis && $selectedCategory) <span class="text-green-700">&middot; {{ $selectedCategory['name'] }}</span>@else <span class="text-gray-400 font-normal">&middot; semua jenis</span>@endif</h2>
                @if($semuaJenis)
                    <a href="{{ $urlRiwayat }}" class="text-sm font-medium text-blue-600 hover:underline">Hanya jenis ini</a>
                @else
                    <a href="{{ $urlRiwayat }}&semua=1" class="text-sm font-medium text-blue-600 hover:underline">Tampilkan semua jenis</a>
                @endif
            </div>

            @if(count($riwayat) === 0)
                <p class="text-sm text-gray-500">Belum ada nilai {{ $semuaJenis ? '' : ($selectedCategory['name'] ?? '') . ' ' }}yang tersimpan pada semester ini.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="text-sm text-gray-500 border-b border-gray-200">
                                <th class="py-2 font-medium">Tanggal</th>
                                <th class="py-2 font-medium">Nama Santri</th>
                                @if($semuaJenis)<th class="py-2 font-medium">Jenis</th>@endif
                                <th class="py-2 font-medium">Penguji</th>
                                <th class="py-2 font-medium">Nilai</th>
                                <th class="py-2 font-medium text-right">Predikat</th>
                                <th class="py-2 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($riwayat as $r)
                                <tr class="text-sm">
                                    <td class="py-3 text-gray-500">{{ \Carbon\Carbon::parse($r['tanggal'])->format('d/m/Y') }}</td>
                                    <td class="py-3 font-medium">{{ $r['nama'] }}</td>
                                    @if($semuaJenis)<td class="py-3 text-gray-500">{{ $r['jenis'] }}</td>@endif
                                    <td class="py-3 text-gray-500">{{ $r['penguji'] ?? '-' }}</td>
                                    <td class="py-3 text-gray-500">{{ $r['nilai'] }}@if($r['maks'] != 100) <span class="text-gray-400">/ {{ $r['maks'] }}</span>@endif</td>
                                    <td class="py-3 text-right font-semibold">{{ $r['predikat'] }}</td>
                                    <td class="py-3 text-right">
                                        @if(!empty($r['id']))
                                            <form method="POST" action="/guru/nilai/{{ $r['id'] }}" data-nama="{{ $r['nama'] }}" data-jenis="{{ $r['jenis'] }}" class="inline"
                                                onsubmit="return confirm('Hapus nilai ' + this.dataset.jenis + ' milik ' + this.dataset.nama + '? Data yang dihapus tidak bisa dikembalikan.')">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="halaqoh_id" value="{{ $selectedGroup['id'] }}">
                                                <input type="hidden" name="category_id" value="{{ $selectedCategory['id'] ?? '' }}">
                                                <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-800">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection
