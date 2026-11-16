# Models

Entitas persistence untuk user/guru/siswa, periode akademik, kelas, halaqoh, presensi, perkembangan Iqra', penilaian, rapor configuration, dan refresh session.

Model memakai UUID dari `github.com/google/uuid`. Nilai enum dan batas integritas final ditegakkan di PostgreSQL migration; jangan mengandalkan GORM `AutoMigrate` sebagai pengganti migration SQL.
