package models

type User struct {
	BaseModel
	Username     string   `gorm:"size:80;not null;uniqueIndex" json:"username"`
	Email        string   `gorm:"size:255;not null;uniqueIndex" json:"email"`
	PasswordHash string   `gorm:"size:255;not null" json:"-"`
	FullName     string   `gorm:"size:180;not null" json:"full_name"`
	Role         string   `gorm:"size:20;not null" json:"role"`
	IsActive     bool     `gorm:"not null;default:true" json:"is_active"`
	TokenVersion uint64   `gorm:"not null;default:0" json:"-"`
	Teacher      *Teacher `gorm:"foreignKey:UserID" json:"teacher,omitempty"`
}

func (User) TableName() string { return "users" }
