package models

import (
	"github.com/google/uuid"
	"time"
)

type IqraProgress struct {
	BaseModel
	StudentID      uuid.UUID  `gorm:"type:uuid;not null;index" json:"student_id"`
	TeacherID      uuid.UUID  `gorm:"type:uuid;not null;index" json:"teacher_id"`
	HalaqohGroupID uuid.UUID  `gorm:"type:uuid;not null;index" json:"halaqoh_group_id"`
	AcademicYearID uuid.UUID  `gorm:"type:uuid;not null;index" json:"academic_year_id"`
	SemesterID     uuid.UUID  `gorm:"type:uuid;not null;index" json:"semester_id"`
	IqraLevel      string     `gorm:"size:30;not null" json:"iqra_level"`
	StartDate      time.Time  `gorm:"type:date;not null" json:"start_date"`
	CompletionDate *time.Time `gorm:"type:date" json:"completion_date,omitempty"`
	LastPage       int        `gorm:"not null;default:0" json:"last_page"`
	Status         string     `gorm:"size:20;not null" json:"status"`
	Note           string     `gorm:"type:text" json:"note,omitempty"`
}

func (IqraProgress) TableName() string { return "iqra_progress" }
