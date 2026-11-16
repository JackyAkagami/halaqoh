package repository

import (
	"context"
	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"strings"
)

type StudentRecordRepository struct{ db *gorm.DB }

func NewStudentRecordRepository(db *gorm.DB) *StudentRecordRepository {
	return &StudentRecordRepository{db: db}
}

func (r *StudentRecordRepository) CreateIqraProgress(ctx context.Context, m *models.IqraProgress) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *StudentRecordRepository) FindIqraProgress(ctx context.Context, id uuid.UUID) (*models.IqraProgress, error) {
	var m models.IqraProgress
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *StudentRecordRepository) ListIqraProgress(ctx context.Context, studentID, teacherID, groupID, yearID, semesterID *uuid.UUID, search string, page PageRequest) ([]models.IqraProgress, PageMeta, error) {
	page = page.Normalize()
	if page.Sort == "" {
		page.Sort, page.Order = "start_date", "DESC"
	}
	query := r.db.WithContext(ctx).Model(&models.IqraProgress{})
	if studentID != nil {
		query = query.Where("student_id = ?", *studentID)
	}
	if teacherID != nil {
		query = query.Where("teacher_id = ?", *teacherID)
	}
	if groupID != nil {
		query = query.Where("halaqoh_group_id = ?", *groupID)
	}
	if yearID != nil {
		query = query.Where("academic_year_id = ?", *yearID)
	}
	if semesterID != nil {
		query = query.Where("semester_id = ?", *semesterID)
	}
	if term := strings.TrimSpace(search); term != "" {
		query = query.Joins("JOIN students st ON st.id = iqra_progress.student_id").Where("(st.full_name ILIKE ? OR st.nis ILIKE ?)", "%"+term+"%", "%"+term+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.IqraProgress
	err := applyOrdering(query, page, map[string]string{"start_date": "iqra_progress.start_date", "created_at": "iqra_progress.created_at", "status": "iqra_progress.status"}).Order("iqra_progress.created_at DESC").Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *StudentRecordRepository) UpdateIqraProgress(ctx context.Context, m *models.IqraProgress) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *StudentRecordRepository) DeleteIqraProgress(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.IqraProgress{}, "id = ?", id).Error
}

func (r *StudentRecordRepository) SaveAttitude(ctx context.Context, m *models.AttitudeAssessment) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *StudentRecordRepository) FindAttitude(ctx context.Context, studentID, semesterID uuid.UUID) (*models.AttitudeAssessment, error) {
	var m models.AttitudeAssessment
	err := r.db.WithContext(ctx).Where("student_id = ? AND semester_id = ?", studentID, semesterID).First(&m).Error
	return &m, err
}
func (r *StudentRecordRepository) FindAttitudeByID(ctx context.Context, id uuid.UUID) (*models.AttitudeAssessment, error) {
	var m models.AttitudeAssessment
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *StudentRecordRepository) ListAttitudes(ctx context.Context, studentID, teacherID, yearID, semesterID *uuid.UUID, search string, page PageRequest) ([]models.AttitudeAssessment, PageMeta, error) {
	page = page.Normalize()
	if page.Sort == "" {
		page.Sort, page.Order = "created_at", "DESC"
	}
	query := r.db.WithContext(ctx).Model(&models.AttitudeAssessment{})
	if studentID != nil {
		query = query.Where("student_id = ?", *studentID)
	}
	if teacherID != nil {
		query = query.Where("teacher_id = ?", *teacherID)
	}
	if yearID != nil {
		query = query.Where("academic_year_id = ?", *yearID)
	}
	if semesterID != nil {
		query = query.Where("semester_id = ?", *semesterID)
	}
	if term := strings.TrimSpace(search); term != "" {
		query = query.Joins("JOIN students st ON st.id = attitude_assessments.student_id").Where("(st.full_name ILIKE ? OR st.nis ILIKE ?)", "%"+term+"%", "%"+term+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.AttitudeAssessment
	err := applyOrdering(query, page, map[string]string{"created_at": "attitude_assessments.created_at"}).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *StudentRecordRepository) DeleteAttitude(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.AttitudeAssessment{}, "id = ?", id).Error
}

func (r *StudentRecordRepository) CreateTeacherNote(ctx context.Context, m *models.TeacherNote) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *StudentRecordRepository) UpdateTeacherNote(ctx context.Context, m *models.TeacherNote) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *StudentRecordRepository) FindTeacherNote(ctx context.Context, id uuid.UUID) (*models.TeacherNote, error) {
	var m models.TeacherNote
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *StudentRecordRepository) ListTeacherNotes(ctx context.Context, studentID, teacherID, yearID, semesterID *uuid.UUID, search string, page PageRequest) ([]models.TeacherNote, PageMeta, error) {
	page = page.Normalize()
	if page.Sort == "" {
		page.Sort, page.Order = "created_at", "DESC"
	}
	query := r.db.WithContext(ctx).Model(&models.TeacherNote{})
	if studentID != nil {
		query = query.Where("student_id = ?", *studentID)
	}
	if teacherID != nil {
		query = query.Where("teacher_id = ?", *teacherID)
	}
	if yearID != nil {
		query = query.Where("academic_year_id = ?", *yearID)
	}
	if semesterID != nil {
		query = query.Where("semester_id = ?", *semesterID)
	}
	if term := strings.TrimSpace(search); term != "" {
		query = query.Joins("JOIN students st ON st.id = teacher_notes.student_id").Where("(st.full_name ILIKE ? OR st.nis ILIKE ?)", "%"+term+"%", "%"+term+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.TeacherNote
	err := applyOrdering(query, page, map[string]string{"created_at": "teacher_notes.created_at", "note_type": "teacher_notes.note_type"}).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *StudentRecordRepository) DeleteTeacherNote(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.TeacherNote{}, "id = ?", id).Error
}
