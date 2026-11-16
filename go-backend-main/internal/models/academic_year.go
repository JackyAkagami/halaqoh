package models

type AcademicYear struct {
	BaseModel
	Name      string `gorm:"size:20;not null;uniqueIndex" json:"name"`
	StartYear int    `gorm:"not null" json:"start_year"`
	EndYear   int    `gorm:"not null" json:"end_year"`
	IsActive  bool   `gorm:"not null;default:false" json:"is_active"`
}

func (AcademicYear) TableName() string { return "academic_years" }
