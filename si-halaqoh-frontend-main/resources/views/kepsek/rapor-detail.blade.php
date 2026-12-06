@extends('layouts.dashboard')
@section('title', 'Rapor - ' . ($rapor['student']['name'] ?? 'Santri'))

@section('content')
    <style>
        @page { size: A4; margin: 14mm; }
        .rapor-doc { font-family: "Times New Roman", Times, serif; color: #000; font-size: 13px; line-height: 1.45; }
        .rapor-doc table { width: 100%; border-collapse: collapse; }
        .rapor-doc .grid-tabel th, .rapor-doc .grid-tabel td { border: 1px solid #000; padding: 4px 8px; vertical-align: top; }
        .rapor-doc .grid-tabel th { background: #f3f4f6; text-align: center; }
        .rapor-doc .identitas td { border: 0; padding: 1px 4px; vertical-align: top; }
        .rapor-doc .kop { display: flex; align-items: center; gap: 12px; padding-bottom: 8px; margin-bottom: 14px; border-bottom: 3px solid #000; }
        .rapor-doc .kop img { width: 68px; height: 68px; object-fit: contain; flex-shrink: 0; }
        .rapor-doc .kop-teks { flex: 1; text-align: center; line-height: 1.25; }
        .rapor-doc .kop-atas { font-family: Arial, Helvetica, sans-serif; font-weight: 700; font-size: 14px; }
        .rapor-doc .kop-nama { font-weight: 700; font-size: 21px; }
        .rapor-doc .kop-alamat { font-style: italic; font-size: 12.5px; }
        .rapor-doc .baris-terpilih td { background: #e5e7eb !important; font-weight: 700; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rapor-doc .tengah { text-align: center; }
        @media print {
            html, body { height: auto !important; overflow: visible !important; background: #fff !important; }
            body * { visibility: hidden !important; }
            #area-rapor, #area-rapor * { visibility: visible !important; }
            #area-rapor { position: absolute; left: 0; top: 0; width: 100%; border: 0 !important; padding: 0 !important; box-shadow: none !important; }
        }
    </style>

    @php
        $balik = '/kepsek/rapor?' . http_build_query(array_filter(['semester_id' => $semesterId, 'halaqoh_id' => $halaqohId]));
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 print:hidden">
        <a href="{{ $balik }}" class="text-sm font-medium text-blue-600 hover:underline">← Kembali ke daftar</a>
        @if($rapor['ok'])
            <button type="button" onclick="window.print()" class="px-5 py-2.5 text-base font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">Cetak / Simpan PDF</button>
        @endif
    </div>

    @if(!$rapor['ok'])
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center max-w-2xl mx-auto">
            <p class="text-gray-700 font-medium">Rapor belum dapat ditampilkan.</p>
            <p class="text-gray-500 text-sm mt-1">{{ $rapor['pesan'] }}</p>
        </div>
    @else
        @if(count($rapor['kurang']) > 0)
            <div class="mb-4 max-w-3xl mx-auto px-4 py-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm print:hidden">
                <p class="font-medium">Nilai belum lengkap, jadi Jumlah Nilai dan keputusan belum dihitung.</p>
                <p class="mt-1">Belum ada nilai: {{ implode(', ', $rapor['kurang']) }}.</p>
            </div>
        @endif

        <div id="area-rapor" class="rapor-doc bg-white border border-gray-200 rounded-xl p-6 sm:p-10 max-w-3xl mx-auto">
            <div class="kop">
                <img src="{{ \App\Support\KopSurat::LOGO_KIRI }}" alt="Logo Kemenag">
                <div class="kop-teks">
                    <div class="kop-atas">{{ \App\Support\KopSurat::BARIS_ATAS }}</div>
                    <div class="kop-nama">{{ \App\Support\KopSurat::NAMA }}</div>
                    <div class="kop-alamat">{{ \App\Support\KopSurat::ALAMAT }}</div>
                    <div class="kop-alamat">{{ \App\Support\KopSurat::WILAYAH }}</div>
                </div>
                <img src="{{ \App\Support\KopSurat::LOGO_KANAN }}" alt="Logo madrasah">
            </div>

            <h1 class="tengah" style="font-size: 16px; font-weight: 700; margin: 0;">{{ $judul }}</h1>
            <p class="tengah" style="margin: 2px 0 14px 0;">{{ $rapor['academic']['semester'] ?? '-' }}, Tahun Ajaran {{ $rapor['academic']['academic_year'] ?? '-' }}</p>

            <table class="identitas" style="margin-bottom: 14px;">
                <tr><td style="width: 150px;">Nama Siswa</td><td style="width: 12px;">:</td><td>{{ $rapor['student']['name'] ?? '-' }}</td></tr>
                <tr><td>NIS / NISN</td><td>:</td><td>{{ ($rapor['student']['nis'] ?? '') ?: '-' }}@if(!empty($rapor['student']['nisn'])) / {{ $rapor['student']['nisn'] }}@endif</td></tr>
                <tr><td>Kelas</td><td>:</td><td>{{ ($rapor['student']['class'] ?? '') ?: '-' }}</td></tr>
                <tr><td>Halaqoh</td><td>:</td><td>{{ $namaHalaqoh ?: '-' }}</td></tr>
                <tr><td>Guru Halaqoh</td><td>:</td><td>{{ $namaGuru ?: '-' }}</td></tr>
                <tr><td>Waktu Munaqosyah</td><td>:</td><td>{{ $waktuMunaqosyah ?: '-' }}</td></tr>
                <tr><td>Penguji</td><td>:</td><td>{{ $namaPenguji ?: '..............................................................' }}</td></tr>
            </table>

            <table class="grid-tabel" style="margin-bottom: 16px;">
                <thead>
                    <tr>
                        <th style="width: 40px;">No</th>
                        <th>Aspek</th>
                        <th style="width: 80px;">Bobot</th>
                        <th style="width: 80px;">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rapor['aspek'] as $a)
                        <tr>
                            <td class="tengah">{{ $a['no'] }}</td>
                            <td>{{ $a['label'] }}</td>
                            <td class="tengah">{{ $a['bobot'] }}</td>
                            <td class="tengah">{{ $a['nilai'] !== null ? \App\Support\Munaqosyah::angka($a['nilai']) : '-' }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="3" style="text-align: right; font-weight: 700;">Jumlah Nilai</td>
                        <td class="tengah" style="font-weight: 700;">{{ $rapor['jumlah'] !== null ? \App\Support\Munaqosyah::angka($rapor['jumlah']) : '-' }}</td>
                    </tr>
                </tbody>
            </table>

            <table class="grid-tabel" style="margin-bottom: 14px;">
                <thead>
                    <tr>
                        <th style="width: 130px;">Rentang</th>
                        <th style="width: 150px;">Predikat</th>
                        <th>Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($keputusan as $i => $k)
                        <tr @if($rapor['indeks'] === $i) class="baris-terpilih" @endif>
                            <td class="tengah">@if($rapor['indeks'] === $i)&#10004; @endif{{ $k['rentang'] }}</td>
                            <td class="tengah">{{ $k['predikat'] }}</td>
                            <td>{{ $k['keputusan'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p style="margin: 0 0 6px 0;">Berdasarkan hasil ujian di atas, siswa dinyatakan:
                <strong>Naik ke level ..............................................</strong> / <strong>Tidak Naik</strong></p>

            <p style="text-align: right; margin: 22px 0 0 0;">{{ $kotaCetak }}, {{ $tanggalCetak }}</p>
            <table style="margin-top: 4px;">
                <tr>
                    <td class="tengah" style="width: 50%; vertical-align: top;">
                        Mengetahui,<br>Kepala Madrasah,
                        <div style="height: 70px;"></div>
                        ( ............................................ )
                    </td>
                    <td class="tengah" style="width: 50%; vertical-align: top;">
                        <br>Penguji,
                        <div style="height: 70px;"></div>
                        ( ............................................ )
                    </td>
                </tr>
            </table>
        </div>
    @endif
@endsection
