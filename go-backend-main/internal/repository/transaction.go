package repository

import (
	"context"
	"gorm.io/gorm"
)

// Repositories binds all persistence adapters to the same DB handle. Inside
// WithinTransaction, every adapter uses the transaction connection.
type Repositories struct {
	Users          *UserRepository
	Students       *StudentRepository
	Teachers       *TeacherRepository
	Academic       *AcademicRepository
	Halaqoh        *HalaqohRepository
	Attendance     *AttendanceRepository
	Assessments    *AssessmentRepository
	StudentRecords *StudentRecordRepository
	GradeScales    *GradeScaleRepository
	Reports        *ReportRepository
	Access         *AccessRepository
}

func NewRepositories(db *gorm.DB) *Repositories {
	return &Repositories{
		Users: NewUserRepository(db), Students: NewStudentRepository(db), Teachers: NewTeacherRepository(db),
		Academic: NewAcademicRepository(db), Halaqoh: NewHalaqohRepository(db),
		Attendance: NewAttendanceRepository(db), Assessments: NewAssessmentRepository(db),
		StudentRecords: NewStudentRecordRepository(db), Access: NewAccessRepository(db),
		GradeScales: NewGradeScaleRepository(db),
		Reports:     NewReportRepository(db),
	}
}

type TransactionManager struct{ db *gorm.DB }

func NewTransactionManager(db *gorm.DB) *TransactionManager { return &TransactionManager{db: db} }
func (m *TransactionManager) WithinTransaction(ctx context.Context, fn func(*Repositories) error) error {
	return m.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error { return fn(NewRepositories(tx)) })
}
