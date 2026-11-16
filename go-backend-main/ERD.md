# Entity Relationship Diagram

ERD ini mengikuti skema aktual pada `migrations/000001_initial_schema.up.sql`.

```mermaid
erDiagram
    users {
        uuid id PK
        varchar username UK
        varchar email UK
        varchar password_hash
        varchar full_name
        varchar role
        boolean is_active
        bigint token_version
    }

    user_refresh_tokens {
        uuid id PK
        uuid user_id FK
        varchar token_hash UK
        timestamptz expires_at
        timestamptz revoked_at
    }

    teachers {
        uuid id PK
        uuid user_id FK,UK
        varchar nip UK
        varchar full_name
        varchar phone
        boolean is_active
    }

    students {
        uuid id PK
        varchar nis UK
        varchar nisn UK
        varchar full_name
        varchar gender
        date birth_date
        text address
        varchar parent_name
        varchar parent_phone
        boolean is_active
    }

    academic_years {
        uuid id PK
        varchar name UK
        integer start_year
        integer end_year
        boolean is_active
    }

    semesters {
        uuid id PK
        uuid academic_year_id FK
        varchar name
        varchar code
        date start_date
        date end_date
    }

    classes {
        uuid id PK
        varchar name
        varchar level
        uuid academic_year_id FK
        uuid homeroom_teacher_id FK
    }

    student_class_enrollments {
        uuid id PK
        uuid student_id FK
        uuid class_id FK
        uuid academic_year_id FK
        date start_date
        date end_date
    }

    halaqoh_groups {
        uuid id PK
        varchar name
        uuid teacher_id FK
        uuid academic_year_id FK
        uuid semester_id FK
        text description
        boolean is_active
    }

    halaqoh_members {
        uuid id PK
        uuid halaqoh_group_id FK
        uuid student_id FK
        date joined_at
        date left_at
        boolean is_active
    }

    attendance {
        uuid id PK
        uuid student_id FK
        uuid halaqoh_group_id FK
        uuid teacher_id FK
        uuid academic_year_id FK
        uuid semester_id FK
        date attendance_date
        varchar status
        text note
    }

    iqra_progress {
        uuid id PK
        uuid student_id FK
        uuid teacher_id FK
        uuid halaqoh_group_id FK
        uuid academic_year_id FK
        uuid semester_id FK
        varchar iqra_level
        date start_date
        date completion_date
        integer last_page
        varchar status
        text note
    }

    assessment_categories {
        uuid id PK
        varchar code UK
        varchar name
        varchar type
        numeric min_score
        numeric max_score
        integer sequence
        boolean is_active
    }

    student_assessments {
        uuid id PK
        uuid student_id FK
        uuid teacher_id FK
        uuid halaqoh_group_id FK
        uuid academic_year_id FK
        uuid semester_id FK
        uuid assessment_category_id FK
        numeric score
        date assessed_at
        text note
    }

    tahfidz_materials {
        uuid id PK
        varchar code UK
        varchar name
        integer sequence
        integer surah_number
        integer ayat_start
        integer ayat_end
        boolean is_active
    }

    tahfidz_assessments {
        uuid id PK
        uuid student_id FK
        uuid teacher_id FK
        uuid halaqoh_group_id FK
        uuid academic_year_id FK
        uuid semester_id FK
        uuid tahfidz_material_id FK
        numeric score
        varchar status
        date assessed_at
        text note
    }

    attitude_assessments {
        uuid id PK
        uuid student_id FK
        uuid teacher_id FK
        uuid academic_year_id FK
        uuid semester_id FK
        numeric attendance_value
        numeric discipline_value
        numeric assignment_value
        text note
    }

    teacher_notes {
        uuid id PK
        uuid student_id FK
        uuid teacher_id FK
        uuid academic_year_id FK
        uuid semester_id FK
        varchar note_type
        text content
    }

    grade_scales {
        uuid id PK
        varchar name
        uuid academic_year_id FK
        numeric passing_score
        boolean is_default
    }

    grade_scale_bands {
        uuid id PK
        uuid grade_scale_id FK
        numeric min_score
        numeric max_score
        varchar letter
        varchar description
    }

    users ||--o| teachers : "profil guru opsional"
    users ||--o{ user_refresh_tokens : "sesi refresh"

    academic_years ||--o{ semesters : "memiliki"
    academic_years ||--o{ classes : "membuka kelas"
    teachers o|--o{ classes : "wali kelas"
    students ||--o{ student_class_enrollments : "riwayat kelas"
    classes ||--o{ student_class_enrollments : "enrollment"

    teachers ||--o{ halaqoh_groups : "membimbing"
    semesters ||--o{ halaqoh_groups : "periode halaqoh"
    halaqoh_groups ||--o{ halaqoh_members : "anggota"
    students ||--o{ halaqoh_members : "bergabung"

    students ||--o{ attendance : "kehadiran"
    teachers ||--o{ attendance : "mencatat"
    halaqoh_groups ||--o{ attendance : "sesi"
    semesters ||--o{ attendance : "periode"

    students ||--o{ iqra_progress : "perkembangan"
    teachers ||--o{ iqra_progress : "membimbing"
    halaqoh_groups ||--o{ iqra_progress : "kelompok"
    semesters ||--o{ iqra_progress : "periode"

    students ||--o{ student_assessments : "nilai tahsin"
    teachers ||--o{ student_assessments : "menilai"
    halaqoh_groups ||--o{ student_assessments : "kelompok"
    semesters ||--o{ student_assessments : "periode"
    assessment_categories ||--o{ student_assessments : "kategori"

    students ||--o{ tahfidz_assessments : "nilai tahfidz"
    teachers ||--o{ tahfidz_assessments : "menilai"
    halaqoh_groups ||--o{ tahfidz_assessments : "kelompok"
    semesters ||--o{ tahfidz_assessments : "periode"
    tahfidz_materials ||--o{ tahfidz_assessments : "materi"

    students ||--o{ attitude_assessments : "sikap"
    teachers ||--o{ attitude_assessments : "menilai"
    semesters ||--o{ attitude_assessments : "periode"
    students ||--o{ teacher_notes : "catatan"
    teachers ||--o{ teacher_notes : "menulis"
    semesters ||--o{ teacher_notes : "periode"

    academic_years o|--o{ grade_scales : "skala nilai tahunan atau global"
    grade_scales ||--o{ grade_scale_bands : "rentang predikat"
```

## Catatan relasi dan constraint

- Semua tabel memiliki primary key UUID. Kolom `created_at` dan `updated_at` dihilangkan dari diagram agar relasi utama lebih mudah dibaca.
- `student_class_enrollments` menyimpan riwayat kelas per tahun pelajaran. `academic_year_id` di tabel tersebut divalidasi bersama `class_id` lewat foreign key komposit ke `classes`; siswa maksimal memiliki satu enrollment per tahun.
- `halaqoh_groups`, `attendance`, `iqra_progress`, `student_assessments`, `tahfidz_assessments`, `attitude_assessments`, dan `teacher_notes` menjaga konsistensi `semester_id` dengan `academic_year_id` menggunakan foreign key komposit.
- Rekap rapor dihitung dari penilaian, sikap, absensi, dan catatan pada periode yang diminta. Tabel `report_cards` dan `report_card_details` tidak dibuat agar hasil hitung tidak diduplikasi.
- Unique constraint membatasi absensi siswa per tanggal dan halaqoh; nilai Tahsin per siswa/semester/kategori; nilai Tahfidz per siswa/semester/materi; sikap per siswa/semester; serta catatan per siswa/semester/jenis.
- Pada Mermaid, garis relasi mewakili keterhubungan foreign key; constraint komposit dan unique tetap dijelaskan pada catatan di atas.
