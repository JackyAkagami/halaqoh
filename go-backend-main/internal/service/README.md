# Service

Use case, validasi lintas data, otorisasi tingkat service, dan transaction orchestration. Service tidak mengambil keputusan akses hanya dari role route; `Actor` berisi principal yang telah diverifikasi, kemudian service memeriksa kepemilikan/relasi melalui `AccessRepository`.

Bulk presensi, Tahsin, Tahfidz, pembuatan halaqoh beserta member, serta aktivasi tahun pelajaran berjalan di dalam `TransactionManager`. Error constraint PostgreSQL dipetakan ke conflict/validation sebelum dikembalikan ke handler.

`AuthService` membuat access token JWT dan refresh token acak. Database hanya menyimpan SHA-256 hash refresh token; refresh merotasi token di dalam transaksi dengan row lock. `UserService` meng-hash password menggunakan bcrypt, menjaga agar selalu ada admin aktif, menonaktifkan profil guru terkait, dan mencabut sesi saat kredensial/role/status akun berubah.
## Grading and reporting

Service menerima `context.Context`, menerapkan aturan domain dan authorization, lalu memanggil repository. `GradingService` mengambil grade scale sesuai tahun pelajaran dan mendelegasikan perhitungan ke `GradeScaleEngine`; fungsi `GetLetterGrade` dan `GetGradeDescription` memakai band konfigurasi, bukan nilai KKM yang ditanam di controller. `ReportService` menyusun rapor hanya dari data pada semester/tahun yang diminta dan menjaga pemeriksaan akses guru di service layer.
