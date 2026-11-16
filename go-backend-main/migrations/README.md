# Migrations

Migration SQL berurutan untuk PostgreSQL. Perubahan skema dikelola terpisah dari startup server.

STEP 3 menyediakan `000001_initial_schema.up.sql` dan `.down.sql`. Setelah memasang golang-migrate CLI, jalankan:

```sh
migrate -path migrations -database 'postgres://postgres:<password>@localhost:5432/halaqoh_db?sslmode=disable' up
migrate -path migrations -database 'postgres://postgres:<password>@localhost:5432/halaqoh_db?sslmode=disable' down 1
```

Gunakan environment/secret manager untuk kredensial di lingkungan bersama; contoh di atas hanya format command lokal. Migration ini memakai PostgreSQL `pgcrypto` untuk default UUID, numeric/check constraints, partial indexes, dan composite foreign keys.

Setelah migration berhasil, isi `.env` (termasuk `SEED_ADMIN_PASSWORD`, `SEED_GURU1_PASSWORD`, `SEED_GURU2_PASSWORD`, dan `SEED_KEPALA_PASSWORD`) lalu jalankan `go run ./cmd/seed`. Command seeder tidak menjalankan migration secara otomatis.
