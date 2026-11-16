package dto

import "github.com/google/uuid"

type LoginRequest struct {
	Username string `json:"username" binding:"required,max=80"`
	Password string `json:"password" binding:"required,max=72"`
}
type RefreshRequest struct {
	RefreshToken string `json:"refresh_token" binding:"required"`
}
type LogoutRequest struct {
	RefreshToken string `json:"refresh_token"`
}

type TeacherProfileRequest struct {
	NIP      string `json:"nip" binding:"omitempty,max=40"`
	FullName string `json:"full_name" binding:"required,max=180"`
	Phone    string `json:"phone" binding:"omitempty,max=30"`
}
type UserRequest struct {
	Username string                 `json:"username" binding:"omitempty,max=80"`
	Email    string                 `json:"email" binding:"omitempty,email,max=255"`
	Password string                 `json:"password" binding:"omitempty,min=8,max=72"`
	FullName string                 `json:"full_name" binding:"omitempty,max=180"`
	Role     string                 `json:"role" binding:"omitempty,oneof=ADMIN GURU KEPALA"`
	IsActive *bool                  `json:"is_active"`
	Teacher  *TeacherProfileRequest `json:"teacher"`
}

type StudentRequest struct {
	NIS         string  `json:"nis" binding:"required,max=40"`
	NISN        string  `json:"nisn" binding:"omitempty,max=40"`
	FullName    string  `json:"full_name" binding:"required,max=180"`
	Gender      string  `json:"gender" binding:"omitempty,oneof=LAKI_LAKI PEREMPUAN"`
	BirthPlace  string  `json:"birth_place" binding:"omitempty,max=100"`
	BirthDate   *string `json:"birth_date" binding:"omitempty,datetime=2006-01-02"`
	Address     string  `json:"address"`
	ParentName  string  `json:"parent_name" binding:"omitempty,max=180"`
	ParentPhone string  `json:"parent_phone" binding:"omitempty,max=30"`
	IsActive    *bool   `json:"is_active"`
}
type TeacherRequest struct {
	UserID   string `json:"user_id" binding:"required,uuid"`
	NIP      string `json:"nip" binding:"omitempty,max=40"`
	FullName string `json:"full_name" binding:"required,max=180"`
	Phone    string `json:"phone" binding:"omitempty,max=30"`
	IsActive *bool  `json:"is_active"`
}

type AcademicYearRequest struct {
	Name      string `json:"name" binding:"required,max=20"`
	StartYear int    `json:"start_year" binding:"required,min=1900,max=2200"`
	EndYear   int    `json:"end_year" binding:"required,min=1900,max=2201"`
	IsActive  bool   `json:"is_active"`
}
type SemesterRequest struct {
	AcademicYearID string `json:"academic_year_id" binding:"required,uuid"`
	Name           string `json:"name" binding:"required,max=80"`
	Code           string `json:"code" binding:"required,max=20"`
	StartDate      string `json:"start_date" binding:"required,datetime=2006-01-02"`
	EndDate        string `json:"end_date" binding:"required,datetime=2006-01-02"`
}
type ClassRequest struct {
	Name              string  `json:"name" binding:"required,max=80"`
	Level             string  `json:"level" binding:"required,max=40"`
	AcademicYearID    string  `json:"academic_year_id" binding:"required,uuid"`
	HomeroomTeacherID *string `json:"homeroom_teacher_id" binding:"omitempty,uuid"`
}
type ClassEnrollmentRequest struct {
	ClassID        string `json:"class_id" binding:"required,uuid"`
	AcademicYearID string `json:"academic_year_id" binding:"required,uuid"`
	StartDate      string `json:"start_date" binding:"omitempty,datetime=2006-01-02"`
}

type HalaqohRequest struct {
	Name           string   `json:"name" binding:"required,max=120"`
	TeacherID      string   `json:"teacher_id" binding:"required,uuid"`
	AcademicYearID string   `json:"academic_year_id" binding:"required,uuid"`
	SemesterID     string   `json:"semester_id" binding:"required,uuid"`
	Description    string   `json:"description"`
	IsActive       *bool    `json:"is_active"`
	StudentIDs     []string `json:"student_ids" binding:"omitempty,dive,uuid"`
}
type HalaqohMembersRequest struct {
	StudentIDs []string `json:"student_ids" binding:"required,min=1,dive,uuid"`
}

type AttendanceRequest struct {
	StudentID      string `json:"student_id" binding:"required,uuid"`
	HalaqohGroupID string `json:"halaqoh_group_id" binding:"required,uuid"`
	TeacherID      string `json:"teacher_id" binding:"omitempty,uuid"`
	AttendanceDate string `json:"attendance_date" binding:"required,datetime=2006-01-02"`
	Status         string `json:"status" binding:"required,oneof=HADIR SAKIT IZIN TANPA_KETERANGAN"`
	Note           string `json:"note"`
}
type AttendanceBulkRequest struct {
	Items []AttendanceRequest `json:"items" binding:"required,min=1,dive"`
}

type IqraRequest struct {
	StudentID      string  `json:"student_id" binding:"required,uuid"`
	HalaqohGroupID string  `json:"halaqoh_group_id" binding:"required,uuid"`
	TeacherID      string  `json:"teacher_id" binding:"omitempty,uuid"`
	IqraLevel      string  `json:"iqra_level" binding:"required,oneof=IQRA_1 IQRA_2 IQRA_3 IQRA_4 IQRA_5 IQRA_6 AL_QURAN"`
	StartDate      string  `json:"start_date" binding:"required,datetime=2006-01-02"`
	CompletionDate *string `json:"completion_date" binding:"omitempty,datetime=2006-01-02"`
	LastPage       int     `json:"last_page" binding:"gte=0"`
	Status         string  `json:"status" binding:"required,oneof=IN_PROGRESS COMPLETED"`
	Note           string  `json:"note"`
}

type CategoryRequest struct {
	Code        string  `json:"code" binding:"required,max=60"`
	Name        string  `json:"name" binding:"required,max=140"`
	Type        string  `json:"type" binding:"required,oneof=TAHSIN TAHFIDZ SIKAP"`
	Description string  `json:"description"`
	MaxScore    float64 `json:"max_score" binding:"omitempty,gte=0,lte=100"`
	MinScore    float64 `json:"min_score" binding:"omitempty,gte=0,lte=100"`
	Sequence    int     `json:"sequence" binding:"gte=0"`
	IsActive    *bool   `json:"is_active"`
}
type AssessmentRequest struct {
	StudentID            string   `json:"student_id" binding:"required,uuid"`
	HalaqohGroupID       string   `json:"halaqoh_group_id" binding:"required,uuid"`
	TeacherID            string   `json:"teacher_id" binding:"omitempty,uuid"`
	AssessmentCategoryID string   `json:"assessment_category_id" binding:"required,uuid"`
	Score                *float64 `json:"score" binding:"required,gte=0,lte=100"`
	Note                 string   `json:"note"`
	AssessedAt           string   `json:"assessed_at" binding:"required,datetime=2006-01-02"`
}
type AssessmentBulkRequest struct {
	Items []AssessmentRequest `json:"items" binding:"required,min=1,dive"`
}

type TahfidzMaterialRequest struct {
	Code        string `json:"code" binding:"required,max=60"`
	Name        string `json:"name" binding:"required,max=140"`
	Sequence    int    `json:"sequence" binding:"gte=0"`
	SurahNumber int    `json:"surah_number" binding:"required,min=1,max=114"`
	AyatStart   *int   `json:"ayat_start" binding:"omitempty,min=1"`
	AyatEnd     *int   `json:"ayat_end" binding:"omitempty,min=1"`
}
type TahfidzAssessmentRequest struct {
	StudentID         string   `json:"student_id" binding:"required,uuid"`
	HalaqohGroupID    string   `json:"halaqoh_group_id" binding:"required,uuid"`
	TeacherID         string   `json:"teacher_id" binding:"omitempty,uuid"`
	TahfidzMaterialID string   `json:"tahfidz_material_id" binding:"required,uuid"`
	Score             *float64 `json:"score" binding:"omitempty,gte=0,lte=100"`
	Status            string   `json:"status" binding:"required,oneof=NOT_STARTED IN_PROGRESS COMPLETED"`
	Note              string   `json:"note"`
	AssessedAt        string   `json:"assessed_at" binding:"required,datetime=2006-01-02"`
}
type TahfidzBulkRequest struct {
	Items []TahfidzAssessmentRequest `json:"items" binding:"required,min=1,dive"`
}

type AttitudeRequest struct {
	StudentID       string   `json:"student_id" binding:"required,uuid"`
	TeacherID       string   `json:"teacher_id" binding:"omitempty,uuid"`
	AcademicYearID  string   `json:"academic_year_id" binding:"omitempty,uuid"`
	SemesterID      string   `json:"semester_id" binding:"required,uuid"`
	AttendanceValue *float64 `json:"attendance_value" binding:"omitempty,gte=0,lte=100"`
	DisciplineValue *float64 `json:"discipline_value" binding:"omitempty,gte=0,lte=100"`
	AssignmentValue *float64 `json:"assignment_value" binding:"omitempty,gte=0,lte=100"`
	Note            string   `json:"note"`
}
type TeacherNoteRequest struct {
	StudentID      string `json:"student_id" binding:"required,uuid"`
	TeacherID      string `json:"teacher_id" binding:"omitempty,uuid"`
	AcademicYearID string `json:"academic_year_id" binding:"omitempty,uuid"`
	SemesterID     string `json:"semester_id" binding:"required,uuid"`
	NoteType       string `json:"note_type" binding:"required,oneof=TAHSIN TAHFIDZ PEMBIMBING"`
	Content        string `json:"content" binding:"required"`
}
type TeacherNoteUpdateRequest struct {
	Content string `json:"content" binding:"required"`
}

func UUIDs(values []string) ([]uuid.UUID, error) {
	ids := make([]uuid.UUID, 0, len(values))
	for _, value := range values {
		id, err := uuid.Parse(value)
		if err != nil {
			return nil, err
		}
		ids = append(ids, id)
	}
	return ids, nil
}
