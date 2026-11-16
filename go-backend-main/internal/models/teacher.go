package models

import "github.com/google/uuid"

type Teacher struct {
	BaseModel
	UserID   uuid.UUID `gorm:"type:uuid;not null;uniqueIndex" json:"user_id"`
	NIP      string    `gorm:"column:nip;size:40;uniqueIndex" json:"nip,omitempty"`
	FullName string    `gorm:"size:180;not null" json:"full_name"`
	Phone    string    `gorm:"size:30" json:"phone,omitempty"`
	IsActive bool      `gorm:"not null;default:true" json:"is_active"`
	User     User      `gorm:"foreignKey:UserID" json:"-"`
}

func (Teacher) TableName() string { return "teachers" }
