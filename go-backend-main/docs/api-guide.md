# Halaqoh/Iqra' Management API

REST API untuk data siswa dan guru, kelas dan halaqoh, absensi, perkembangan Iqra', penilaian, serta rapor. Kontrak endpoint lengkap tersedia pada [OpenAPI](openapi.yaml).

## Alamat

Base path API: `/api/v1`.

Saat server berjalan pada port default:

- Swagger UI: `http://localhost:8080/swagger/index.html`
- OpenAPI JSON/YAML: `http://localhost:8080/swagger/openapi.yaml`
- Contoh endpoint: `http://localhost:8080/api/v1/students`

Jalankan HTTP server dari root project dengan `go run ./cmd/server` setelah konfigurasi `.env` dan migration database siap.

## Autentikasi

`POST /api/v1/auth/login` tidak memerlukan token. Kirim username dan password:

```bash
curl -X POST http://localhost:8080/api/v1/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"admin","password":"<password>"}'
```

Response berisi `access_token`, `refresh_token`, tipe token, waktu kedaluwarsa, dan data user aman. Gunakan **access token** untuk endpoint yang memerlukan autentikasi:

```bash
curl http://localhost:8080/api/v1/students?page=1\&limit=20 \
  -H 'Authorization: Bearer <access_token>'
```

Di Swagger UI, tekan **Authorize** lalu masukkan access token. Swagger akan mengirimkannya dengan skema Bearer.

- `POST /auth/refresh` menerima `refresh_token` dan merotasinya. Simpan token baru dari response; refresh token lama tidak dapat digunakan kembali.
- `POST /auth/logout` memerlukan access token dan dapat menerima `refresh_token` di body untuk mencabut sesi refresh.
- `GET /auth/me` mengembalikan user yang sedang login.

## Role dan akses

| Role | Akses umum |
| --- | --- |
| `ADMIN` | Mengelola user dan master data; membaca serta mengelola data akademik. |
| `GURU` | Membaca data sesuai tanggung jawabnya; mencatat absensi, Iqra', dan penilaian untuk siswa di bawah tanggung jawabnya. |
| `KEPALA` | Membaca data akademik dan rapor. |

OpenAPI menampilkan role yang diizinkan route pada kolom **Roles** di daftar endpoint. Service juga memeriksa kepemilikan siswa/kelas/halaqoh. Akses ke sebuah route tidak otomatis memberi akses ke semua record. Penolakan akses mengembalikan HTTP `403`.

## Format response

Response sukses memakai envelope konsisten:

```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": [],
  "meta": {
    "page": 1,
    "limit": 20,
    "total": 45,
    "total_pages": 3
  },
  "errors": null
}
```

Untuk response non-list, `meta` biasanya objek kosong. Response error memiliki `success: false`, pesan, dan `errors`; kesalahan validasi mengelompokkan pesan berdasarkan nama field.

Status yang umum:

| HTTP | Arti |
| --- | --- |
| `200` | Berhasil mengambil atau memperbarui data. |
| `201` | Data berhasil dibuat. |
| `204` | Data berhasil dihapus; tidak ada body response. |
| `400` | JSON, UUID, filter, atau pagination tidak valid. |
| `401` | Token tidak valid/kedaluwarsa atau login gagal. |
| `403` | Role atau akses ke record tidak diizinkan. |
| `404` | Data tidak ditemukan. |
| `409` | Data duplikat atau konflik relasi. |
| `422` | Field request tidak lolos validasi. |
| `500` | Kesalahan internal. |

## Pagination, pencarian, dan filter

Endpoint list menerima parameter yang ditampilkan pada OpenAPI masing-masing. Parameter pagination yang umum:

| Parameter | Default | Keterangan |
| --- | --- | --- |
| `page` | `1` | Nomor halaman, mulai dari 1. |
| `limit` | `20` | Jumlah item; maksimum `100`. |
| `search` | — | Pencarian teks pada endpoint yang mendukungnya. |
| `sort` | — | Kolom sort yang diizinkan endpoint. |
| `order` | `asc` | Arah pengurutan: `asc` atau `desc`. |

Filter UUID dan rentang tanggal hanya berlaku pada endpoint yang mencantumkannya di OpenAPI. Tanggal memakai format `YYYY-MM-DD`. Contoh:

```text
GET /api/v1/students?class_id=<uuid>&search=Ahmad&page=1&limit=20
GET /api/v1/attendance?student_id=<uuid>&start_date=2026-07-01&end_date=2026-12-31
```

## Aturan data penting

- ID resource menggunakan UUID.
- Status absensi: `HADIR`, `SAKIT`, `IZIN`, `TANPA_KETERANGAN`.
- Nilai Tahsin dan Tahfidz berada pada rentang `0` sampai `100`.
- Status Tahfidz: `NOT_STARTED`, `IN_PROGRESS`, `COMPLETED`.
- Level Iqra': `IQRA_1` sampai `IQRA_6`, atau `AL_QURAN`.
- Kategori catatan guru: `TAHSIN`, `TAHFIDZ`, `PEMBIMBING`.
- Request bulk menerima array `items`. Jika satu item gagal divalidasi atau bertentangan dengan data tersimpan, transaksi bulk dibatalkan.
- Rapor dibentuk dari data siswa dan periode akademik yang diminta; nilai antarsemester tidak digabung.

## Daftar endpoint

Daftar berikut mencerminkan route yang terdaftar saat dokumentasi dibuat. Detail field request, filter, contoh schema, dan response ada di OpenAPI/Swagger.


### Authentication

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `POST` | `/auth/login` | Login and issue access/refresh tokens | Publik |
| `POST` | `/auth/refresh` | Rotate refresh token | Publik |
| `POST` | `/auth/logout` | Revoke refresh token | ADMIN, GURU, KEPALA |
| `GET` | `/auth/me` | Get authenticated user | ADMIN, GURU, KEPALA |

### Users

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/users` | List users | ADMIN |
| `POST` | `/users` | Create user | ADMIN |
| `GET` | `/users/{id}` | Get user | ADMIN |
| `PUT` | `/users/{id}` | Update user | ADMIN |
| `DELETE` | `/users/{id}` | Delete user | ADMIN |

### Students

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/students` | List students | ADMIN, GURU, KEPALA |
| `POST` | `/students` | Create student | ADMIN |
| `GET` | `/students/{id}` | Get student | ADMIN, GURU, KEPALA |
| `PUT` | `/students/{id}` | Update student | ADMIN |
| `DELETE` | `/students/{id}` | Delete student | ADMIN |
| `POST` | `/students/{id}/class-enrollments` | Assign student to class for academic year | ADMIN |

### Teachers

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/teachers` | List teachers | ADMIN, KEPALA |
| `POST` | `/teachers` | Create teacher | ADMIN |
| `GET` | `/teachers/{id}` | Get teacher | ADMIN, GURU, KEPALA |
| `PUT` | `/teachers/{id}` | Update teacher | ADMIN |
| `DELETE` | `/teachers/{id}` | Delete teacher | ADMIN |

### Academic

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/classes` | List classes | ADMIN, GURU, KEPALA |
| `POST` | `/classes` | Create class | ADMIN |
| `GET` | `/classes/{id}` | Get class | ADMIN, GURU, KEPALA |
| `PUT` | `/classes/{id}` | Update class | ADMIN |
| `DELETE` | `/classes/{id}` | Delete class | ADMIN |
| `GET` | `/academic-years` | List academic years | ADMIN, GURU, KEPALA |
| `POST` | `/academic-years` | Create academic year | ADMIN |
| `GET` | `/academic-years/{id}` | Get academic year | ADMIN, GURU, KEPALA |
| `PUT` | `/academic-years/{id}` | Update academic year | ADMIN |
| `DELETE` | `/academic-years/{id}` | Delete academic year | ADMIN |
| `GET` | `/semesters` | List semesters | ADMIN, GURU, KEPALA |
| `POST` | `/semesters` | Create semester | ADMIN |
| `GET` | `/semesters/{id}` | Get semester | ADMIN, GURU, KEPALA |
| `PUT` | `/semesters/{id}` | Update semester | ADMIN |
| `DELETE` | `/semesters/{id}` | Delete semester | ADMIN |

### Halaqoh

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/halaqoh` | List halaqoh groups | ADMIN, GURU, KEPALA |
| `POST` | `/halaqoh` | Create halaqoh and assign members | ADMIN |
| `GET` | `/halaqoh/{id}` | Get halaqoh | ADMIN, GURU, KEPALA |
| `PUT` | `/halaqoh/{id}` | Update halaqoh | ADMIN |
| `DELETE` | `/halaqoh/{id}` | Deactivate halaqoh | ADMIN |
| `GET` | `/halaqoh/{id}/members` | List halaqoh members | ADMIN, GURU, KEPALA |
| `POST` | `/halaqoh/{id}/members` | Add members | ADMIN, GURU |
| `DELETE` | `/halaqoh/{id}/members/{studentId}` | Remove member | ADMIN, GURU |

### Attendance

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/attendance` | List attendance | ADMIN, GURU, KEPALA |
| `POST` | `/attendance` | Create attendance record | ADMIN, GURU |
| `POST` | `/attendance/bulk` | Create attendance records transactionally | ADMIN, GURU |
| `GET` | `/attendance/summary` | Summarize attendance | ADMIN, GURU, KEPALA |
| `GET` | `/attendance/{id}` | Get attendance | ADMIN, GURU, KEPALA |
| `PUT` | `/attendance/{id}` | Update attendance | ADMIN, GURU |
| `DELETE` | `/attendance/{id}` | Delete attendance | ADMIN, GURU |

### Iqra

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/iqra/progress` | List Iqra progress | ADMIN, GURU, KEPALA |
| `POST` | `/iqra/progress` | Create Iqra progress | ADMIN, GURU |
| `GET` | `/iqra/progress/{id}` | Get Iqra progress | ADMIN, GURU, KEPALA |
| `PUT` | `/iqra/progress/{id}` | Update Iqra progress | ADMIN, GURU |
| `DELETE` | `/iqra/progress/{id}` | Delete Iqra progress | ADMIN, GURU |

### Assessments

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/assessment-categories` | List assessment categories | ADMIN, GURU, KEPALA |
| `POST` | `/assessment-categories` | Create assessment category | ADMIN |
| `PUT` | `/assessment-categories/{id}` | Update assessment category | ADMIN |
| `DELETE` | `/assessment-categories/{id}` | Deactivate assessment category | ADMIN |
| `GET` | `/assessments` | List Tahsin assessments | ADMIN, GURU, KEPALA |
| `POST` | `/assessments` | Create assessment | ADMIN, GURU |
| `POST` | `/assessments/bulk` | Create assessments transactionally | ADMIN, GURU |
| `GET` | `/assessments/{id}` | Get assessment | ADMIN, GURU, KEPALA |
| `PUT` | `/assessments/{id}` | Update assessment | ADMIN, GURU |
| `DELETE` | `/assessments/{id}` | Delete assessment | ADMIN, GURU |

### Tahfidz

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/tahfidz/materials` | List Tahfidz materials | ADMIN, GURU, KEPALA |
| `POST` | `/tahfidz/materials` | Create material | ADMIN |
| `PUT` | `/tahfidz/materials/{id}` | Update material | ADMIN |
| `DELETE` | `/tahfidz/materials/{id}` | Deactivate material | ADMIN |
| `GET` | `/tahfidz/assessments` | List Tahfidz assessments | ADMIN, GURU, KEPALA |
| `POST` | `/tahfidz/assessments` | Create Tahfidz assessment | ADMIN, GURU |
| `POST` | `/tahfidz/assessments/bulk` | Create Tahfidz assessments transactionally | ADMIN, GURU |
| `PUT` | `/tahfidz/assessments/{id}` | Update Tahfidz assessment | ADMIN, GURU |
| `DELETE` | `/tahfidz/assessments/{id}` | Delete Tahfidz assessment | ADMIN, GURU |

### Attitude

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/attitude-assessments` | List attitude assessments | ADMIN, GURU, KEPALA |
| `POST` | `/attitude-assessments` | Create or update attitude values | ADMIN, GURU |
| `PUT` | `/attitude-assessments/{id}` | Update attitude assessment | ADMIN, GURU |
| `DELETE` | `/attitude-assessments/{id}` | Delete attitude assessment | ADMIN, GURU |

### Teacher Notes

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/teacher-notes` | List teacher notes | ADMIN, GURU, KEPALA |
| `POST` | `/teacher-notes` | Create teacher note | ADMIN, GURU |
| `PUT` | `/teacher-notes/{id}` | Update teacher note | ADMIN, GURU |
| `DELETE` | `/teacher-notes/{id}` | Delete teacher note | ADMIN, GURU |

### Reports

| Method | Endpoint | Fungsi | Role route |
| --- | --- | --- | --- |
| `GET` | `/reports/students/{studentId}` | Generate report for active academic year | ADMIN, GURU, KEPALA |
| `GET` | `/reports/students/{studentId}/semester/{semesterId}` | Generate semester report | ADMIN, GURU, KEPALA |
| `GET` | `/reports/students/{studentId}/academic-year/{academicYearId}` | Generate annual report | ADMIN, GURU, KEPALA |
