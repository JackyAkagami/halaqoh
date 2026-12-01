{{--
    Selector kelompok halaqoh. Halaman hanya menampilkan dan menyimpan data
    untuk SATU kelompok yang dipilih.

    Parameter:
      $action     URL halaman (mis. '/guru/absensi')
      $groups     daftar kelompok (array berisi id, name)
      $selectedId id kelompok terpilih
      $keep       (opsional) query lain yang dipertahankan saat ganti kelompok, mis. ['tanggal' => '2026-11-18']
--}}
<form method="GET" action="{{ $action }}"
    style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem 1.25rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
    @foreach(($keep ?? []) as $key => $value)
        @if($value !== null && $value !== '')
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <label for="pilihHalaqoh" style="font-size: 0.875rem; font-weight: 600; color: #374151; white-space: nowrap;">Pilih Kelompok Halaqoh:</label>
    <select id="pilihHalaqoh" name="halaqoh_id" onchange="this.form.submit()"
        style="padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #fff; min-width: 220px; max-width: 100%;">
        @foreach($groups as $g)
            <option value="{{ $g['id'] }}" @selected($selectedId === $g['id'])>{{ $g['name'] }}</option>
        @endforeach
    </select>
    <noscript>
        <button type="submit" style="padding: 0.5rem 0.75rem; font-size: 0.875rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background-color: #f9fafb;">Tampilkan</button>
    </noscript>
</form>
