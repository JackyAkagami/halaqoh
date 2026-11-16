# Menjalankan HTTP server

Entry point berada di `cmd/server/main.go`. Dari root project, siapkan `.env`, jalankan migration PostgreSQL, lalu jalankan:

```sh
go run ./cmd/server
```

Server mendengarkan `APP_PORT` (default `8080`), memeriksa koneksi database sebelum menerima request, dan berhenti dengan graceful saat menerima SIGINT/SIGTERM. Server tidak menjalankan migration atau seed secara otomatis.

Swagger UI tersedia di `/swagger/index.html` dan spesifikasi di `/swagger/openapi.yaml` setelah server aktif. Pastikan `CORS_ALLOWED_ORIGINS` mencakup origin frontend atau halaman dokumentasi yang akan mengirim request.

Konfigurasi wajib: `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_NAME`, dan `JWT_SECRET` minimal 32 byte. Detail opsi ada di `.env.example`.
