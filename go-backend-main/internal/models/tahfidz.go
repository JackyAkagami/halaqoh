package models

import (
	"github.com/google/uuid"
	"time"
)

type TahfidzMaterial struct {
	BaseModel
	Code        string `gorm:"size:60;not null;uniqueIndex" json:"code"`
	Name        string `gorm:"size:140;not null" json:"name"`
	Sequence    int    `gorm:"not null;default:0;index" json:"sequence"`
	SurahNumber int    `gorm:"not null" json:"surah_number"`
	AyatStart   *int   `json:"ayat_start,omitempty"`
	AyatEnd     *int   `json:"ayat_end,omitempty"`
	IsActive    bool   `gorm:"not null;default:true;index" json:"is_active"`
}

func (TahfidzMaterial) TableName() string { return "tahfidz_materials" }

type TahfidzAssessment struct {
	BaseModel
	StudentID         uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_tahfidz_assessment,priority:1;index:ix_tahfidz_period_student,priority:1" json:"student_id"`
	TeacherID         uuid.UUID `gorm:"type:uuid;not null;index" json:"teacher_id"`
	HalaqohGroupID    uuid.UUID `gorm:"type:uuid;not null;index" json:"halaqoh_group_id"`
	AcademicYearID    uuid.UUID `gorm:"type:uuid;not null;index:ix_tahfidz_period_student,priority:2" json:"academic_year_id"`
	SemesterID        uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_tahfidz_assessment,priority:2;index:ix_tahfidz_period_student,priority:3" json:"semester_id"`
	TahfidzMaterialID uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_tahfidz_assessment,priority:3" json:"tahfidz_material_id"`
	Score             *float64  `gorm:"type:numeric(5,2)" json:"score,omitempty"`
	Status            string    `gorm:"size:20;not null" json:"status"`
	Note              string    `gorm:"type:text" json:"note,omitempty"`
	AssessedAt        time.Time `gorm:"type:date;not null" json:"assessed_at"`
}

func (TahfidzAssessment) TableName() string { return "tahfidz_assessments" }
