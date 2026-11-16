# Dokumentasi API

- [Panduan API](api-guide.md): autentikasi, format response, role, dan contoh penggunaan.
- [Spesifikasi OpenAPI](openapi.yaml): kontrak mesin untuk seluruh route yang saat ini terdaftar.
- [Dokumentasi HTML interaktif](index.html): Swagger UI statis dengan pemilih alamat base API.
- Swagger UI dilayani di `/swagger/index.html`; file OpenAPI tersedia di `/swagger/openapi.yaml` setelah server HTTP dijalankan.

Untuk membuka halaman HTML interaktif tanpa entry point backend, jalankan dari root project:

```sh
python3 -m http.server 8081 --directory docs
```

Kemudian buka `http://localhost:8081` dan pastikan server API berjalan pada base URL yang dimasukkan. Jika port/origin dokumentasi berbeda dengan API, origin dokumentasi harus diizinkan oleh konfigurasi CORS API. File CSS dan JavaScript Swagger UI dimuat dari jsDelivr, sehingga browser memerlukan akses internet.

`openapi.yaml` adalah sumber referensi untuk path, method, parameter, skema request, role route, dan response. Perbarui spesifikasi ini saat route atau DTO berubah.
