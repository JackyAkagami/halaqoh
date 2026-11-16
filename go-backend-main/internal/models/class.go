package models

import (
	"time"

	"github.com/google/uuid"
)

type Class struct {
	BaseModel
	Name              string     `gorm:"size:80;not null" json:"name"`
	Level             string     `gorm:"size:40;not null" json:"level"`
	AcademicYearID    uuid.UUID  `gorm:"type:uuid;not null;index" json:"academic_year_id"`
	HomeroomTeacherID *uuid.UUID `gorm:"type:uuid;index" json:"homeroom_teacher_id,omitempty"`
}

func (Class) TableName() string { return "classes" }

type StudentClassEnrollment struct {
	BaseModel
	StudentID      uuid.UUID  `gorm:"type:uuid;not null;uniqueIndex:ux_enrollment_student_year,priority:1" json:"student_id"`
	ClassID        uuid.UUID  `gorm:"type:uuid;not null;index" json:"class_id"`
	AcademicYearID uuid.UUID  `gorm:"type:uuid;not null;uniqueIndex:ux_enrollment_student_year,priority:2" json:"academic_year_id"`
	StartDate      time.Time  `gorm:"type:date;not null" json:"start_date"`
	EndDate        *time.Time `gorm:"type:date" json:"end_date,omitempty"`
}

func (StudentClassEnrollment) TableName() string { return "student_class_enrollments" }
