CREATE EXTENSION IF NOT EXISTS pgcrypto;

CREATE TABLE users (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    username varchar(80) NOT NULL UNIQUE,
    email varchar(255) NOT NULL UNIQUE,
    password_hash varchar(255) NOT NULL,
    full_name varchar(180) NOT NULL,
    role varchar(20) NOT NULL CHECK (role IN ('ADMIN','GURU','KEPALA')),
    is_active boolean NOT NULL DEFAULT true,
    token_version bigint NOT NULL DEFAULT 0,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE teachers (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL UNIQUE REFERENCES users(id) ON DELETE RESTRICT,
    nip varchar(40) UNIQUE,
    full_name varchar(180) NOT NULL,
    phone varchar(30),
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE students (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    nis varchar(40) NOT NULL UNIQUE,
    nisn varchar(40) UNIQUE,
    full_name varchar(180) NOT NULL,
    gender varchar(20) CHECK (gender IS NULL OR gender IN ('LAKI_LAKI','PEREMPUAN')),
    birth_place varchar(100),
    birth_date date,
    address text,
    parent_name varchar(180),
    parent_phone varchar(30),
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX ix_students_full_name ON students (full_name);
CREATE INDEX ix_students_active ON students (is_active);

CREATE TABLE academic_years (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name varchar(20) NOT NULL UNIQUE,
    start_year integer NOT NULL,
    end_year integer NOT NULL,
    is_active boolean NOT NULL DEFAULT false,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT ck_academic_year_range CHECK (end_year = start_year + 1)
);
CREATE UNIQUE INDEX ux_academic_year_single_active ON academic_years (is_active) WHERE is_active;

CREATE TABLE semesters (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    academic_year_id uuid NOT NULL REFERENCES academic_years(id) ON DELETE RESTRICT,
    name varchar(80) NOT NULL,
    code varchar(20) NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT ux_semester_year_code UNIQUE (academic_year_id, code),
    CONSTRAINT ux_semester_id_year UNIQUE (id, academic_year_id),
    CONSTRAINT ck_semester_dates CHECK (end_date >= start_date)
);

CREATE TABLE classes (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name varchar(80) NOT NULL,
    level varchar(40) NOT NULL,
    academic_year_id uuid NOT NULL REFERENCES academic_years(id) ON DELETE RESTRICT,
    homeroom_teacher_id uuid REFERENCES teachers(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT ux_classes_name_year UNIQUE (name, academic_year_id),
    CONSTRAINT ux_class_id_year UNIQUE (id, academic_year_id)
);
CREATE INDEX ix_classes_teacher ON classes (homeroom_teacher_id);

CREATE TABLE student_class_enrollments (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id uuid NOT NULL REFERENCES students(id) ON DELETE RESTRICT,
    class_id uuid NOT NULL,
    academic_year_id uuid NOT NULL,
    start_date date NOT NULL,
    end_date date,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT fk_enrollment_class_year FOREIGN KEY (class_id, academic_year_id) REFERENCES classes(id, academic_year_id) ON DELETE RESTRICT,
    CONSTRAINT ux_enrollment_student_year UNIQUE (student_id, academic_year_id),
    CONSTRAINT ck_enrollment_dates CHECK (end_date IS NULL OR end_date >= start_date)
);
CREATE INDEX ix_enrollment_class ON student_class_enrollments (class_id);

CREATE TABLE halaqoh_groups (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name varchar(120) NOT NULL,
    teacher_id uuid NOT NULL REFERENCES teachers(id) ON DELETE RESTRICT,
    academic_year_id uuid NOT NULL,
    semester_id uuid NOT NULL,
    description text,
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT fk_halaqoh_semester_year FOREIGN KEY (semester_id, academic_year_id) REFERENCES semesters(id, academic_year_id) ON DELETE RESTRICT,
    CONSTRAINT ux_halaqoh_id_period UNIQUE (id, academic_year_id, semester_id)
);
CREATE INDEX ix_halaqoh_teacher_period ON halaqoh_groups (teacher_id, academic_year_id, semester_id);

CREATE TABLE halaqoh_members (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    halaqoh_group_id uuid NOT NULL REFERENCES halaqoh_groups(id) ON DELETE RESTRICT,
    student_id uuid NOT NULL REFERENCES students(id) ON DELETE RESTRICT,
    joined_at date NOT NULL,
    left_at date,
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT ck_halaqoh_member_dates CHECK (left_at IS NULL OR left_at >= joined_at)
);
CREATE UNIQUE INDEX ux_halaqoh_member_active ON halaqoh_members (halaqoh_group_id, student_id) WHERE is_active;
CREATE INDEX ix_halaqoh_members_student ON halaqoh_members (student_id, is_active);

CREATE TABLE attendance (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id uuid NOT NULL REFERENCES students(id) ON DELETE RESTRICT,
    halaqoh_group_id uuid NOT NULL,
    teacher_id uuid NOT NULL REFERENCES teachers(id) ON DELETE RESTRICT,
    academic_year_id uuid NOT NULL,
    semester_id uuid NOT NULL,
    attendance_date date NOT NULL,
    status varchar(30) NOT NULL CHECK (status IN ('HADIR','SAKIT','IZIN','TANPA_KETERANGAN')),
    note text,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT fk_attendance_group_period FOREIGN KEY (halaqoh_group_id, academic_year_id, semester_id) REFERENCES halaqoh_groups(id, academic_year_id, semester_id) ON DELETE RESTRICT,
    CONSTRAINT fk_attendance_semester_period FOREIGN KEY (semester_id, academic_year_id) REFERENCES semesters(id, academic_year_id) ON DELETE RESTRICT,
    CONSTRAINT ux_attendance_student_date_group UNIQUE (student_id, attendance_date, halaqoh_group_id)
);
CREATE INDEX ix_attendance_period_student ON attendance (semester_id, student_id);
CREATE INDEX ix_attendance_group_date ON attendance (halaqoh_group_id, attendance_date);

CREATE TABLE iqra_progress (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id uuid NOT NULL REFERENCES students(id) ON DELETE RESTRICT,
    teacher_id uuid NOT NULL REFERENCES teachers(id) ON DELETE RESTRICT,
    halaqoh_group_id uuid NOT NULL,
    academic_year_id uuid NOT NULL,
    semester_id uuid NOT NULL,
    iqra_level varchar(30) NOT NULL CHECK (iqra_level IN ('IQRA_1','IQRA_2','IQRA_3','IQRA_4','IQRA_5','IQRA_6','AL_QURAN')),
    start_date date NOT NULL,
    completion_date date,
    last_page integer NOT NULL DEFAULT 0 CHECK (last_page >= 0),
    status varchar(20) NOT NULL CHECK (status IN ('IN_PROGRESS','COMPLETED')),
    note text,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT fk_iqra_group_period FOREIGN KEY (halaqoh_group_id, academic_year_id, semester_id) REFERENCES halaqoh_groups(id, academic_year_id, semester_id) ON DELETE RESTRICT,
    CONSTRAINT fk_iqra_semester_period FOREIGN KEY (semester_id, academic_year_id) REFERENCES semesters(id, academic_year_id) ON DELETE RESTRICT,
    CONSTRAINT ck_iqra_completion CHECK (completion_date IS NULL OR completion_date >= start_date),
    CONSTRAINT ck_iqra_status_completion CHECK ((status = 'COMPLETED') = (completion_date IS NOT NULL))
);
CREATE INDEX ix_iqra_student_period ON iqra_progress (student_id, academic_year_id, semester_id);

CREATE TABLE assessment_categories (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code varchar(60) NOT NULL UNIQUE,
    name varchar(140) NOT NULL,
    type varchar(20) NOT NULL CHECK (type IN ('TAHSIN','TAHFIDZ','SIKAP')),
    description text,
    max_score numeric(5,2) NOT NULL DEFAULT 100 CHECK (max_score BETWEEN 0 AND 100),
    min_score numeric(5,2) NOT NULL DEFAULT 0 CHECK (min_score BETWEEN 0 AND 100),
    sequence integer NOT NULL DEFAULT 0,
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT ck_assessment_category_range CHECK (max_score >= min_score)
);
CREATE INDEX ix_assessment_categories_type ON assessment_categories (type, is_active, sequence);

CREATE TABLE student_assessments (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id uuid NOT NULL REFERENCES students(id) ON DELETE RESTRICT,
    teacher_id uuid NOT NULL REFERENCES teachers(id) ON DELETE RESTRICT,
    halaqoh_group_id uuid NOT NULL,
    academic_year_id uuid NOT NULL,
    semester_id uuid NOT NULL,
    assessment_category_id uuid NOT NULL REFERENCES assessment_categories(id) ON DELETE RESTRICT,
    score numeric(5,2) NOT NULL CHECK (score BETWEEN 0 AND 100),
    note text,
    assessed_at date NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT fk_assessment_group_period FOREIGN KEY (halaqoh_group_id, academic_year_id, semester_id) REFERENCES halaqoh_groups(id, academic_year_id, semester_id) ON DELETE RESTRICT,
    CONSTRAINT fk_assessment_semester_period FOREIGN KEY (semester_id, academic_year_id) REFERENCES semesters(id, academic_year_id) ON DELETE RESTRICT,
    CONSTRAINT ux_student_assessment UNIQUE (student_id, semester_id, assessment_category_id)
);
CREATE INDEX ix_assessment_period_student ON student_assessments (student_id, academic_year_id, semester_id);
CREATE INDEX ix_assessment_period ON student_assessments (semester_id, academic_year_id);

CREATE TABLE tahfidz_materials (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code varchar(60) NOT NULL UNIQUE,
    name varchar(140) NOT NULL,
    sequence integer NOT NULL DEFAULT 0,
    surah_number integer NOT NULL CHECK (surah_number BETWEEN 1 AND 114),
    ayat_start integer CHECK (ayat_start IS NULL OR ayat_start > 0),
    ayat_end integer CHECK (ayat_end IS NULL OR ayat_end > 0),
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT ck_tahfidz_material_ayat CHECK (ayat_end IS NULL OR ayat_start IS NULL OR ayat_end >= ayat_start)
);
CREATE INDEX ix_tahfidz_materials_sequence ON tahfidz_materials (sequence);

CREATE TABLE tahfidz_assessments (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id uuid NOT NULL REFERENCES students(id) ON DELETE RESTRICT,
    teacher_id uuid NOT NULL REFERENCES teachers(id) ON DELETE RESTRICT,
    halaqoh_group_id uuid NOT NULL,
    academic_year_id uuid NOT NULL,
    semester_id uuid NOT NULL,
    tahfidz_material_id uuid NOT NULL REFERENCES tahfidz_materials(id) ON DELETE RESTRICT,
    score numeric(5,2) CHECK (score IS NULL OR score BETWEEN 0 AND 100),
    status varchar(20) NOT NULL CHECK (status IN ('NOT_STARTED','IN_PROGRESS','COMPLETED')),
    note text,
    assessed_at date NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT fk_tahfidz_group_period FOREIGN KEY (halaqoh_group_id, academic_year_id, semester_id) REFERENCES halaqoh_groups(id, academic_year_id, semester_id) ON DELETE RESTRICT,
    CONSTRAINT fk_tahfidz_semester_period FOREIGN KEY (semester_id, academic_year_id) REFERENCES semesters(id, academic_year_id) ON DELETE RESTRICT,
    CONSTRAINT ck_tahfidz_status_score CHECK (status = 'NOT_STARTED' OR score IS NOT NULL),
    CONSTRAINT ux_tahfidz_assessment UNIQUE (student_id, semester_id, tahfidz_material_id)
);
CREATE INDEX ix_tahfidz_period_student ON tahfidz_assessments (student_id, academic_year_id, semester_id);
CREATE INDEX ix_tahfidz_period ON tahfidz_assessments (semester_id, academic_year_id);

CREATE TABLE attitude_assessments (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id uuid NOT NULL REFERENCES students(id) ON DELETE RESTRICT,
    teacher_id uuid NOT NULL REFERENCES teachers(id) ON DELETE RESTRICT,
    academic_year_id uuid NOT NULL,
    semester_id uuid NOT NULL,
    attendance_value numeric(5,2) CHECK (attendance_value IS NULL OR attendance_value BETWEEN 0 AND 100),
    discipline_value numeric(5,2) CHECK (discipline_value IS NULL OR discipline_value BETWEEN 0 AND 100),
    assignment_value numeric(5,2) CHECK (assignment_value IS NULL OR assignment_value BETWEEN 0 AND 100),
    note text,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT fk_attitude_semester_period FOREIGN KEY (semester_id, academic_year_id) REFERENCES semesters(id, academic_year_id) ON DELETE RESTRICT,
    CONSTRAINT ux_attitude_student_semester UNIQUE (student_id, semester_id)
);
CREATE INDEX ix_attitude_period_student ON attitude_assessments (semester_id, student_id);

CREATE TABLE teacher_notes (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id uuid NOT NULL REFERENCES students(id) ON DELETE RESTRICT,
    teacher_id uuid NOT NULL REFERENCES teachers(id) ON DELETE RESTRICT,
    academic_year_id uuid NOT NULL,
    semester_id uuid NOT NULL,
    note_type varchar(20) NOT NULL CHECK (note_type IN ('TAHSIN','TAHFIDZ','PEMBIMBING')),
    content text NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT fk_teacher_note_semester_period FOREIGN KEY (semester_id, academic_year_id) REFERENCES semesters(id, academic_year_id) ON DELETE RESTRICT,
    CONSTRAINT ux_teacher_note UNIQUE (student_id, semester_id, note_type)
);
CREATE INDEX ix_teacher_notes_period_student ON teacher_notes (semester_id, student_id);

CREATE TABLE grade_scales (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name varchar(100) NOT NULL,
    academic_year_id uuid REFERENCES academic_years(id) ON DELETE RESTRICT,
    passing_score numeric(5,2) NOT NULL CHECK (passing_score BETWEEN 0 AND 100),
    is_default boolean NOT NULL DEFAULT false,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX ux_grade_scale_default_global ON grade_scales (is_default) WHERE is_default AND academic_year_id IS NULL;
CREATE UNIQUE INDEX ux_grade_scale_default_year ON grade_scales (academic_year_id) WHERE is_default AND academic_year_id IS NOT NULL;

CREATE TABLE grade_scale_bands (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    grade_scale_id uuid NOT NULL REFERENCES grade_scales(id) ON DELETE RESTRICT,
    min_score numeric(5,2) NOT NULL CHECK (min_score BETWEEN 0 AND 100),
    max_score numeric(5,2) NOT NULL CHECK (max_score BETWEEN 0 AND 100),
    letter varchar(5) NOT NULL,
    description varchar(120) NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT ck_grade_scale_band_range CHECK (max_score >= min_score),
    CONSTRAINT ux_grade_scale_band_min UNIQUE (grade_scale_id, min_score)
);

CREATE TABLE user_refresh_tokens (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash varchar(255) NOT NULL UNIQUE,
    expires_at timestamptz NOT NULL,
    revoked_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX ix_refresh_tokens_user_expiry ON user_refresh_tokens (user_id, expires_at);
