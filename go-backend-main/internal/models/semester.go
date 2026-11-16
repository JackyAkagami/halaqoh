package models

import (
	"github.com/google/uuid"
	"time"
)

type Semester struct {
	BaseModel
	AcademicYearID uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_semester_year_code,priority:1" json:"academic_year_id"`
	Name           string    `gorm:"size:80;not null" json:"name"`
	Code           string    `gorm:"size:20;not null;uniqueIndex:ux_semester_year_code,priority:2" json:"code"`
	StartDate      time.Time `gorm:"type:date;not null" json:"start_date"`
	EndDate        time.Time `gorm:"type:date;not null" json:"end_date"`
}

func (Semester) TableName() string { return "semesters" }
