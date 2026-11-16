package models

import "time"

type Student struct {
	BaseModel
	NIS         string     `gorm:"size:40;not null;uniqueIndex" json:"nis"`
	NISN        string     `gorm:"size:40;uniqueIndex" json:"nisn,omitempty"`
	FullName    string     `gorm:"size:180;not null;index" json:"full_name"`
	Gender      *string    `gorm:"size:20" json:"gender,omitempty"`
	BirthPlace  string     `gorm:"size:100" json:"birth_place,omitempty"`
	BirthDate   *time.Time `json:"birth_date,omitempty"`
	Address     string     `gorm:"type:text" json:"address,omitempty"`
	ParentName  string     `gorm:"size:180" json:"parent_name,omitempty"`
	ParentPhone string     `gorm:"size:30" json:"parent_phone,omitempty"`
	IsActive    bool       `gorm:"not null;default:true;index" json:"is_active"`
}

func (Student) TableName() string { return "students" }
