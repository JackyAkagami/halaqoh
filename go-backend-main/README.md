# Halaqoh/Iqra' Management API

Backend REST API untuk pengelolaan siswa, guru, kelas, tahun pelajaran, halaqoh, absensi, perkembangan Iqra', penilaian Tahsin/Tahfidz, sikap, catatan guru, dan rapor semester.

## Teknologi

- Go 1.25+
- Gin, GORM, PostgreSQL
- JWT access/refresh token dan bcrypt
- UUID, validasi request, SQL migration, dan OpenAPI/Swagger UI
- Struktur modular: handler, service/use case, repository, model, middleware

## Dokumen

- [ERD dan relasi database](ERD.md)
- [Panduan API](docs/api-guide.md)
- [Spesifikasi OpenAPI](docs/openapi.yaml)
- [Panduan migration](migrations/README.md)
- [Panduan seed](cmd/seed/README.md)
- [Panduan testing](tests/README.md)

## Prasyarat

1. Go 1.25 atau lebih baru. Installer untuk [Windows, macOS, dan Linux tersedia di situs resmi Go](https://go.dev/doc/install).
2. PostgreSQL yang berjalan dan dapat menerima koneksi lokal.
3. `psql` client untuk membuat database dan menerapkan migration.
4. OpenSSL atau PowerShell untuk membuat secret lokal.

### Instalasi Go

Unduh installer Go untuk OS Anda dari [dokumentasi resmi Go](https://go.dev/doc/install). Setelah instalasi, buka terminal baru dan periksa:

- Linux/macOS (Terminal): `go version`
- Windows (PowerShell): `go version`

### Instalasi PostgreSQL

Pilih cara instalasi sesuai OS:

- **Windows:** gunakan [installer PostgreSQL](https://www.postgresql.org/download/windows/). Pastikan komponen PostgreSQL Server dan command-line tools terpasang; catat password admin yang dibuat installer. Installer memasang server sebagai Windows service. Jika `psql` belum dikenali, tambahkan folder `C:\Program Files\PostgreSQL\<versi>\bin` ke `PATH`.
- **macOS:** gunakan [paket resmi PostgreSQL untuk macOS](https://www.postgresql.org/download/macosx/), [Postgres.app](https://postgresapp.com/), atau Homebrew (`brew install postgresql`). Untuk Homebrew, server bisa dijalankan dengan `brew services start postgresql`; untuk Postgres.app, buka aplikasinya dan inisialisasi server.
- **Linux:** gunakan paket dari [halaman distribusi PostgreSQL](https://www.postgresql.org/download/linux/) dan service manager distribusi Anda. Nama paket, langkah inisialisasi cluster, serta nama service dapat berbeda antar distribusi.

Pada Windows, status service dapat diperiksa melalui **Services** atau PowerShell:

```powershell
Get-Service *postgres*
```

Jika service belum berjalan, jalankan dari PowerShell Administrator. Nama service biasanya menyertakan versi PostgreSQL:

```powershell
Start-Service -Name 'postgresql-x64-18'
```

Ganti nama contoh `postgresql-x64-18` dengan nama service yang ditampilkan oleh `Get-Service *postgres*`.

Pada Linux dengan systemd, nama service umumnya `postgresql`:

```sh
sudo systemctl enable --now postgresql
systemctl status postgresql --no-pager
```

Periksa client dan koneksi dengan `psql --version`, lalu jalankan:

```sh
psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -W -c "SELECT version();"
```

## Setup database

Jalankan dari terminal pada root project. `createuser` dan `createdb` tersedia bersama PostgreSQL command-line tools. Sesuaikan nama user admin jika berbeda. Perintah pertama meminta password baru untuk role aplikasi:

Linux:

```sh
sudo -u postgres createuser --pwprompt halaqoh_app
sudo -u postgres createdb -O halaqoh_app halaqoh_db
```

macOS (contoh jika role admin database sama dengan nama user macOS):

```sh
createuser -h 127.0.0.1 -p 5432 -U "$(whoami)" --pwprompt halaqoh_app
createdb -h 127.0.0.1 -p 5432 -U "$(whoami)" -O halaqoh_app halaqoh_db
```

Windows PowerShell (gunakan `createuser.exe` dan `createdb.exe` jika ekstensi diperlukan):

```powershell
createuser -h 127.0.0.1 -p 5432 -U postgres --pwprompt halaqoh_app
createdb -h 127.0.0.1 -p 5432 -U postgres -O halaqoh_app halaqoh_db
```

Untuk database yang sudah dibuat, lewati kedua perintah tersebut. Jangan gunakan role superuser `postgres` untuk deployment aplikasi.

## Konfigurasi environment

Salin file contoh saat pertama setup. Jangan menimpa `.env` yang sudah berisi konfigurasi pribadi.

Linux/macOS:

```sh
cp .env.example .env
chmod 600 .env
```

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Buat secret acak untuk JWT. Linux/macOS (jika OpenSSL tersedia):

```sh
openssl rand -hex 32
```

Windows PowerShell:

```powershell
$bytes = New-Object byte[] 32
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$rng.GetBytes($bytes)
-join ($bytes | ForEach-Object { $_.ToString('x2') })
```

Salin hasilnya ke `JWT_SECRET` di `.env`. Secret minimal 32 byte. Untuk `DB_PASSWORD`, gunakan password role `halaqoh_app` yang dibuat sebelumnya. Isi file `.env` dengan editor teks; format variabel dan nilainya sama pada semua OS.

Nilai database lokal yang perlu diisi:

```env
APP_ENV=development
APP_PORT=8080

DB_HOST=127.0.0.1
DB_PORT=5432
DB_USER=halaqoh_app
DB_PASSWORD=<password-role-halaqoh_app>
DB_NAME=halaqoh_db
DB_SSLMODE=disable

JWT_SECRET=<secret-acak-minimal-32-byte>
JWT_ISSUER=halaqoh-api
JWT_ACCESS_EXPIRES=15m
JWT_REFRESH_EXPIRES=168h

CORS_ALLOWED_ORIGINS=http://localhost:3000,http://localhost:8081
LOGIN_RATE_LIMIT=5
LOGIN_RATE_WINDOW=1m
```

`APP_ENV` menerima `development`, `test`, atau `production`. Semua opsi seed dan pengaturan lainnya dijelaskan pada [.env.example](.env.example).

## Migration database

Server **tidak** menjalankan migration otomatis. Untuk database baru, terapkan migration awal dari root project. `psql` akan meminta password `halaqoh_app`:

Linux/macOS:

```sh
psql -h 127.0.0.1 -p 5432 -U halaqoh_app -d halaqoh_db -W \
  -v ON_ERROR_STOP=1 -f migrations/000001_initial_schema.up.sql
```

Windows PowerShell:

```powershell
psql -h 127.0.0.1 -p 5432 -U halaqoh_app -d halaqoh_db -W `
  -v ON_ERROR_STOP=1 -f migrations/000001_initial_schema.up.sql
```

Jalankan migration ini satu kali untuk database baru. Migration membuat tabel, constraint, index, dan extension `pgcrypto` yang digunakan UUID.

## Seed data awal

Seeder membuat user `admin`, `guru1`, `guru2`, `kepala`, profil guru, tahun pelajaran, semester, kategori penilaian, materi Tahfidz, dan grade scale. Isi password seed di `.env` sebelum menjalankan:

```env
SEED_ADMIN_PASSWORD=<password-minimal-8-karakter>
SEED_GURU1_PASSWORD=<password-minimal-8-karakter>
SEED_GURU2_PASSWORD=<password-minimal-8-karakter>
SEED_KEPALA_PASSWORD=<password-minimal-8-karakter>
```

Kemudian jalankan:

```sh
go run ./cmd/seed
```

Password disimpan dalam bentuk bcrypt. Seeder aman dijalankan ulang: data yang sudah ada tidak direset. Jika `SEED_ACADEMIC_YEAR_START` tidak diisi, tahun pelajaran dihitung dari tahun kalender saat ini dengan periode Juli–Juni.

## Menjalankan backend

Dari root project:

```sh
go run ./cmd/server
```

Server membaca `.env`, memverifikasi koneksi PostgreSQL, kemudian mendengarkan `APP_PORT` (default `8080`). Server berhenti dengan graceful shutdown saat menerima `Ctrl+C` atau sinyal terminasi.

Periksa server dan dokumentasi.

Linux/macOS:

```sh
curl -i http://localhost:8080/swagger/index.html
curl -i http://localhost:8080/swagger/openapi.yaml
```

Windows PowerShell:

```powershell
curl.exe -i http://localhost:8080/swagger/index.html
curl.exe -i http://localhost:8080/swagger/openapi.yaml
```

Endpoint API menggunakan prefix `/api/v1`. Contoh endpoint terproteksi:

```sh
curl -i http://localhost:8080/api/v1/auth/me \
  -H 'Authorization: Bearer <access_token>'
```

Di PowerShell, jalankan perintah yang sama memakai `curl.exe`.

## Dokumentasi interaktif

Swagger UI yang disajikan backend:

```text
http://localhost:8080/swagger/index.html
```

Halaman dokumentasi statis dengan kolom untuk mengganti alamat API.

Linux/macOS:

```sh
python3 -m http.server 8081 --directory docs
```

Windows PowerShell:

```powershell
py -m http.server 8081 --directory docs
```

Buka `http://localhost:8081`. Agar tombol **Try it out** bisa mengirim request ke backend di port `8080`, tambahkan origin dokumentasi tersebut ke `CORS_ALLOWED_ORIGINS` di `.env`, lalu restart server.

Untuk login, panggil `POST /api/v1/auth/login` dengan username/password seed. Masukkan nilai `access_token` pada tombol **Authorize** di Swagger UI. Gunakan `refresh_token` hanya untuk memperbarui sesi atau logout.

## Testing

Jalankan unit test dan pemeriksaan seluruh package:

```sh
go test ./...
```

Test integrasi PostgreSQL berjalan jika `TEST_DATABASE_URL` diatur. Test membuat schema sementara yang terisolasi, menerapkan migration dan seed di dalamnya, lalu menghapus schema tersebut saat selesai. Gunakan database testing terpisah dengan role yang boleh membuat dan menghapus schema; jangan arahkan test ke database production.

## Catatan operasional

- Server memerlukan migration yang sudah diterapkan dan tidak melakukan seed otomatis.
- Jangan commit `.env` atau membagikan `JWT_SECRET`, password database, maupun password seed.
- Batasi `CORS_ALLOWED_ORIGINS` pada origin frontend/dokumentasi yang memang digunakan.
- Rekap rapor dihitung dari data penilaian, sikap, absensi, dan catatan per periode; tabel hasil rapor tidak diduplikasi.
