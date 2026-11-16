# Repository

Repository persistence berbasis `context.Context` dan GORM. Implementasi menerima `*gorm.DB` lewat constructor; koneksi tidak disimpan sebagai global.

`Repositories` mengumpulkan adapter yang memakai handle database yang sama. `TransactionManager.WithinTransaction` membuat set repository baru dengan handle transaksi, sehingga bulk write dan operasi lintas tabel dapat rollback bersama. Validasi role dan keputusan izin tetap milik service; `AccessRepository` hanya mengembalikan fakta relasi yang dibutuhkan service.

List query menggunakan `PageRequest`, batas limit, placeholder parameter untuk input, dan allowlist kolom sorting. Error GORM dikembalikan tanpa diterjemahkan agar service dapat memetakan not found/conflict sesuai use case.

`GradeScaleRepository` memilih grade scale default khusus tahun pelajaran terlebih dahulu, lalu memakai default global bila konfigurasi tahunan tidak tersedia. Bands dimuat terurut dan dipakai grading engine; nilai KKM berasal dari grade scale yang terpilih.
