package models

import "github.com/google/uuid"

type TeacherNote struct {
	BaseModel
	StudentID      uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_teacher_note,priority:1" json:"student_id"`
	TeacherID      uuid.UUID `gorm:"type:uuid;not null;index" json:"teacher_id"`
	AcademicYearID uuid.UUID `gorm:"type:uuid;not null;index" json:"academic_year_id"`
	SemesterID     uuid.UUID `gorm:"type:uuid;not null;uniqueIndex:ux_teacher_note,priority:2" json:"semester_id"`
	NoteType       string    `gorm:"size:20;not null;uniqueIndex:ux_teacher_note,priority:3" json:"note_type"`
	Content        string    `gorm:"type:text;not null" json:"content"`
}

func (TeacherNote) TableName() string { return "teacher_notes" }
