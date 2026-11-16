package models

import (
	"github.com/google/uuid"
	"time"
)

type AssessmentCategory struct {
	BaseModel
	Code        string  `gorm:"size:60;not null;uniqueIndex" json:"code"`
	Name        string  `gorm:"size:140;not null" json:"name"`
	Type        string  `gorm:"size:20;not null;index" json:"type"`
	Description string  `gorm:"type:text" json:"description,omitempty"`
	MaxScore    float64 `gorm:"type:numeric(5,2);not null;default:100" json:"max_score"`
	MinScore    float64 `gorm:"type:numeric(5,2);not null;default:0" json:"min_score"`
	Sequence    int     `gorm:"not null;default:0" json:"sequence"`
	IsActive    bool    `gorm:"not null;default:true;index" json:"is_active"`
}

func (AssessmentCategory) TableName() string { return "assessment_categories" }

type StudentAssessment struct {
	BaseModel
	StudentID            uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_student_assessment,priority:1;index:ix_assessment_period_student,priority:1" json:"student_id"`
	TeacherID            uuid.UUID `gorm:"type:uuid;not null;index" json:"teacher_id"`
	HalaqohGroupID       uuid.UUID `gorm:"type:uuid;not null;index" json:"halaqoh_group_id"`
	AcademicYearID       uuid.UUID `gorm:"type:uuid;not null;index:ix_assessment_period_student,priority:2" json:"academic_year_id"`
	SemesterID           uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_student_assessment,priority:2;index:ix_assessment_period_student,priority:3" json:"semester_id"`
	AssessmentCategoryID uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_student_assessment,priority:3" json:"assessment_category_id"`
	Score                float64   `gorm:"type:numeric(5,2);not null" json:"score"`
	Note                 string    `gorm:"type:text" json:"note,omitempty"`
	AssessedAt           time.Time `gorm:"type:date;not null" json:"assessed_at"`
}

func (StudentAssessment) TableName() string { return "student_assessments" }
