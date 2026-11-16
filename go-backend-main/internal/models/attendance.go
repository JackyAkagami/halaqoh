package models

import (
	"github.com/google/uuid"
	"time"
)

type Attendance struct {
	BaseModel
	StudentID      uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_attendance_student_date_group,priority:1;index:ix_attendance_period_student,priority:2" json:"student_id"`
	HalaqohGroupID uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_attendance_student_date_group,priority:3;index" json:"halaqoh_group_id"`
	TeacherID      uuid.UUID `gorm:"type:uuid;not null;index" json:"teacher_id"`
	AcademicYearID uuid.UUID `gorm:"type:uuid;not null;index" json:"academic_year_id"`
	SemesterID     uuid.UUID `gorm:"type:uuid;not null;index:ix_attendance_period_student,priority:1" json:"semester_id"`
	AttendanceDate time.Time `gorm:"type:date;not null;uniqueIndex:ux_attendance_student_date_group,priority:2;index" json:"attendance_date"`
	Status         string    `gorm:"size:30;not null" json:"status"`
	Note           string    `gorm:"type:text" json:"note,omitempty"`
}

func (Attendance) TableName() string { return "attendance" }
