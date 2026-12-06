<?php

namespace App\Support;

/**
 * Kop surat rapor madrasah (mengikuti rapor resmi madrasah, M_IRSYAD_M.pdf).
 * Ubah teks di sini bila ada perubahan; logo ada di public/images.
 */
final class KopSurat
{
    public const BARIS_ATAS = 'KEMENTERIAN AGAMA REPUBLIK INDONESIA';
    public const NAMA = 'MIS ASAADATUL ABADIYAH';
    public const ALAMAT = 'JL. TANJUNG DUREN DALAM IV/25 RT 004/003';
    public const WILAYAH = 'Kecamatan Grogol Petamburan, Kota Adm. Jakarta Barat - Dki Jakarta';

    /** Logo kiri (Kemenag) dan kanan (madrasah). */
    public const LOGO_KIRI = '/images/logo-kemenag.png';
    public const LOGO_KANAN = '/images/logo-mi-aa.jpeg';
}
