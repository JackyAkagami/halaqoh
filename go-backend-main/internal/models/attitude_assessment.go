package models

import "github.com/google/uuid"

type AttitudeAssessment struct {
	BaseModel
	StudentID       uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_attitude_student_semester,priority:1" json:"student_id"`
	TeacherID       uuid.UUID `gorm:"type:uuid;not null;index" json:"teacher_id"`
	AcademicYearID  uuid.UUID `gorm:"type:uuid;not null;index" json:"academic_year_id"`
	SemesterID      uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_attitude_student_semester,priority:2" json:"semester_id"`
	AttendanceValue *float64  `gorm:"type:numeric(5,2)" json:"attendance_value,omitempty"`
	DisciplineValue *float64  `gorm:"type:numeric(5,2)" json:"discipline_value,omitempty"`
	AssignmentValue *float64  `gorm:"type:numeric(5,2)" json:"assignment_value,omitempty"`
	Note            string    `gorm:"type:text" json:"note,omitempty"`
}

func (AttitudeAssessment) TableName() string { return "attitude_assessments" }
