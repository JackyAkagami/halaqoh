package models

import (
	"github.com/google/uuid"
	"time"
)

type HalaqohGroup struct {
	BaseModel
	Name           string    `gorm:"size:120;not null" json:"name"`
	TeacherID      uuid.UUID `gorm:"type:uuid;not null;index" json:"teacher_id"`
	AcademicYearID uuid.UUID `gorm:"type:uuid;not null;index" json:"academic_year_id"`
	SemesterID     uuid.UUID `gorm:"type:uuid;not null;index" json:"semester_id"`
	Description    string    `gorm:"type:text" json:"description,omitempty"`
	IsActive       bool      `gorm:"not null;default:true;index" json:"is_active"`
}

func (HalaqohGroup) TableName() string { return "halaqoh_groups" }

type HalaqohMember struct {
	BaseModel
	HalaqohGroupID uuid.UUID  `gorm:"type:uuid;not null;uniqueIndex:ux_halaqoh_member,priority:1" json:"halaqoh_group_id"`
	StudentID      uuid.UUID  `gorm:"type:uuid;not null;uniqueIndex:ux_halaqoh_member,priority:2" json:"student_id"`
	JoinedAt       time.Time  `gorm:"type:date;not null" json:"joined_at"`
	LeftAt         *time.Time `gorm:"type:date" json:"left_at,omitempty"`
	IsActive       bool       `gorm:"not null;default:true;index" json:"is_active"`
	Student        Student    `gorm:"foreignKey:StudentID" json:"student,omitempty"`
}

func (HalaqohMember) TableName() string { return "halaqoh_members" }
