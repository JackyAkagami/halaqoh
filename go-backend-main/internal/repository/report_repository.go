package repository

import (
	"context"
	"errors"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
)

type StudentReportIdentity struct {
	Student models.Student
	Class   *models.Class
}

type ReportTahsinRow struct {
	CategoryID uuid.UUID `gorm:"column:category_id"`
	Name       string    `gorm:"column:name"`
	Sequence   int       `gorm:"column:sequence"`
	Score      *float64  `gorm:"column:score"`
}

type ReportTahfidzRow struct {
	MaterialID uuid.UUID `gorm:"column:material_id"`
	Name       string    `gorm:"column:name"`
	Sequence   int       `gorm:"column:sequence"`
	Score      *float64  `gorm:"column:score"`
	Status     *string   `gorm:"column:status"`
}

type ReportNoteRow struct {
	NoteType string `gorm:"column:note_type"`
	Content  string `gorm:"column:content"`
}

type ReportRepository struct{ db *gorm.DB }

func NewReportRepository(db *gorm.DB) *ReportRepository { return &ReportRepository{db: db} }

func (r *ReportRepository) FindStudentIdentity(ctx context.Context, studentID, yearID uuid.UUID) (*StudentReportIdentity, error) {
	var student models.Student
	if err := r.db.WithContext(ctx).First(&student, "id = ?", studentID).Error; err != nil {
		return nil, err
	}
	result := &StudentReportIdentity{Student: student}
	var class models.Class
	err := r.db.WithContext(ctx).Table("student_class_enrollments sce").
		Select("classes.*").
		Joins("JOIN classes ON classes.id = sce.class_id AND classes.academic_year_id = sce.academic_year_id").
		Where("sce.student_id = ? AND sce.academic_year_id = ?", studentID, yearID).
		First(&class).Error
	if err == nil {
		result.Class = &class
	} else if !errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, err
	}
	return result, nil
}

func (r *ReportRepository) ListTahsin(ctx context.Context, studentID, yearID, semesterID uuid.UUID) ([]ReportTahsinRow, error) {
	var rows []ReportTahsinRow
	err := r.db.WithContext(ctx).Table("assessment_categories ac").
		Select("ac.id AS category_id, ac.name, ac.sequence, sa.score").
		Joins(`LEFT JOIN student_assessments sa ON sa.assessment_category_id = ac.id
			AND sa.student_id = ? AND sa.academic_year_id = ? AND sa.semester_id = ?`, studentID, yearID, semesterID).
		Where("ac.type = ? AND (ac.is_active = true OR sa.id IS NOT NULL)", models.AssessmentTahsin).
		Order("ac.sequence ASC, ac.name ASC").Scan(&rows).Error
	return rows, err
}

func (r *ReportRepository) ListTahfidz(ctx context.Context, studentID, yearID, semesterID uuid.UUID) ([]ReportTahfidzRow, error) {
	var rows []ReportTahfidzRow
	err := r.db.WithContext(ctx).Table("tahfidz_materials tm").
		Select("tm.id AS material_id, tm.name, tm.sequence, ta.score, ta.status").
		Joins(`LEFT JOIN tahfidz_assessments ta ON ta.tahfidz_material_id = tm.id
			AND ta.student_id = ? AND ta.academic_year_id = ? AND ta.semester_id = ?`, studentID, yearID, semesterID).
		Where("tm.is_active = true OR ta.id IS NOT NULL").
		Order("tm.sequence ASC, tm.name ASC").Scan(&rows).Error
	return rows, err
}

func (r *ReportRepository) FindAttitude(ctx context.Context, studentID, yearID, semesterID uuid.UUID) (*models.AttitudeAssessment, error) {
	var row models.AttitudeAssessment
	err := r.db.WithContext(ctx).Where("student_id = ? AND academic_year_id = ? AND semester_id = ?", studentID, yearID, semesterID).First(&row).Error
	return &row, err
}

func (r *ReportRepository) AttendanceSummary(ctx context.Context, studentID, yearID, semesterID uuid.UUID) (AttendanceSummary, error) {
	var result AttendanceSummary
	err := r.db.WithContext(ctx).Model(&models.Attendance{}).
		Select(`COUNT(*) FILTER (WHERE status = ?) AS present,
			COUNT(*) FILTER (WHERE status = ?) AS sick,
			COUNT(*) FILTER (WHERE status = ?) AS permission,
			COUNT(*) FILTER (WHERE status = ?) AS absent,
			COUNT(*) AS total`, models.AttendancePresent, models.AttendanceSick, models.AttendancePermission, models.AttendanceAbsent).
		Where("student_id = ? AND academic_year_id = ? AND semester_id = ?", studentID, yearID, semesterID).
		Scan(&result).Error
	if err == nil && result.Total > 0 {
		result.Percentage = float64(result.Present) * 100 / float64(result.Total)
	}
	return result, err
}

func (r *ReportRepository) ListNotes(ctx context.Context, studentID, yearID, semesterID uuid.UUID) ([]ReportNoteRow, error) {
	var rows []ReportNoteRow
	err := r.db.WithContext(ctx).Model(&models.TeacherNote{}).
		Select("note_type, content").
		Where("student_id = ? AND academic_year_id = ? AND semester_id = ?", studentID, yearID, semesterID).
		Order("note_type ASC").Scan(&rows).Error
	return rows, err
}
