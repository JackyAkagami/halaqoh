package models

import "github.com/google/uuid"

type GradeScale struct {
	BaseModel
	Name           string           `gorm:"size:100;not null" json:"name"`
	AcademicYearID *uuid.UUID       `gorm:"type:uuid;index" json:"academic_year_id,omitempty"`
	PassingScore   float64          `gorm:"type:numeric(5,2);not null" json:"passing_score"`
	IsDefault      bool             `gorm:"not null;default:false;index" json:"is_default"`
	Bands          []GradeScaleBand `gorm:"foreignKey:GradeScaleID" json:"bands,omitempty"`
}

func (GradeScale) TableName() string { return "grade_scales" }

type GradeScaleBand struct {
	BaseModel
	GradeScaleID uuid.UUID `gorm:"type:uuid;not null;index" json:"grade_scale_id"`
	MinScore     float64   `gorm:"type:numeric(5,2);not null" json:"min_score"`
	MaxScore     float64   `gorm:"type:numeric(5,2);not null" json:"max_score"`
	Letter       string    `gorm:"size:5;not null" json:"letter"`
	Description  string    `gorm:"size:120;not null" json:"description"`
}

func (GradeScaleBand) TableName() string { return "grade_scale_bands" }
