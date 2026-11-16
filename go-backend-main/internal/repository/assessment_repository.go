package repository

import (
	"context"
	"strings"
	"time"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
)

type AssessmentFilter struct {
	StudentID  *uuid.UUID
	TeacherID  *uuid.UUID
	GroupID    *uuid.UUID
	YearID     *uuid.UUID
	SemesterID *uuid.UUID
	Type       string
	Search     string
	Page       PageRequest
}

type AssessmentRepository struct{ db *gorm.DB }

func NewAssessmentRepository(db *gorm.DB) *AssessmentRepository { return &AssessmentRepository{db: db} }
func (r *AssessmentRepository) CreateCategory(ctx context.Context, m *models.AssessmentCategory) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *AssessmentRepository) FindCategory(ctx context.Context, id uuid.UUID) (*models.AssessmentCategory, error) {
	var m models.AssessmentCategory
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *AssessmentRepository) ListCategories(ctx context.Context, kind string, activeOnly bool, search string, page PageRequest) ([]models.AssessmentCategory, PageMeta, error) {
	page = page.Normalize()
	query := r.db.WithContext(ctx).Model(&models.AssessmentCategory{})
	if kind != "" {
		query = query.Where("type = ?", kind)
	}
	if activeOnly {
		query = query.Where("is_active = true")
	}
	if search != "" {
		query = query.Where("(name ILIKE ? OR code ILIKE ?)", "%"+search+"%", "%"+search+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.AssessmentCategory
	err := applyOrdering(query, page, map[string]string{"": "sequence", "name": "name", "sequence": "sequence"}).Order("name ASC").Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *AssessmentRepository) UpdateCategory(ctx context.Context, m *models.AssessmentCategory) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *AssessmentRepository) DeleteCategory(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.AssessmentCategory{}, "id = ?", id).Error
}

func (r *AssessmentRepository) Create(ctx context.Context, m *models.StudentAssessment) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *AssessmentRepository) CreateBatch(ctx context.Context, rows []models.StudentAssessment) error {
	if len(rows) == 0 {
		return nil
	}
	return r.db.WithContext(ctx).CreateInBatches(&rows, 200).Error
}
func (r *AssessmentRepository) FindByID(ctx context.Context, id uuid.UUID) (*models.StudentAssessment, error) {
	var m models.StudentAssessment
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *AssessmentRepository) Update(ctx context.Context, m *models.StudentAssessment) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *AssessmentRepository) Delete(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.StudentAssessment{}, "id = ?", id).Error
}
func (r *AssessmentRepository) List(ctx context.Context, f AssessmentFilter) ([]models.StudentAssessment, PageMeta, error) {
	page := f.Page.Normalize()
	if page.Sort == "" {
		page.Sort, page.Order = "assessed_at", "DESC"
	}
	query := r.db.WithContext(ctx).Model(&models.StudentAssessment{})
	if f.StudentID != nil {
		query = query.Where("student_id = ?", *f.StudentID)
	}
	if f.TeacherID != nil {
		query = query.Where("teacher_id = ?", *f.TeacherID)
	}
	if f.GroupID != nil {
		query = query.Where("halaqoh_group_id = ?", *f.GroupID)
	}
	if f.YearID != nil {
		query = query.Where("academic_year_id = ?", *f.YearID)
	}
	if f.SemesterID != nil {
		query = query.Where("semester_id = ?", *f.SemesterID)
	}
	if f.Type != "" {
		query = query.Joins("JOIN assessment_categories ac ON ac.id = student_assessments.assessment_category_id").Where("ac.type = ?", f.Type)
	}
	if f.Search != "" {
		query = query.Joins("JOIN students st ON st.id = student_assessments.student_id").Where("(st.full_name ILIKE ? OR st.nis ILIKE ?)", "%"+f.Search+"%", "%"+f.Search+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.StudentAssessment
	err := applyOrdering(query, page, map[string]string{"assessed_at": "student_assessments.assessed_at", "created_at": "student_assessments.created_at", "score": "student_assessments.score"}).Order("student_assessments.created_at DESC").Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}

func (r *AssessmentRepository) CreateTahfidzMaterial(ctx context.Context, m *models.TahfidzMaterial) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *AssessmentRepository) FindTahfidzMaterial(ctx context.Context, id uuid.UUID) (*models.TahfidzMaterial, error) {
	var m models.TahfidzMaterial
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *AssessmentRepository) ListTahfidzMaterials(ctx context.Context, activeOnly bool, search string, page PageRequest) ([]models.TahfidzMaterial, PageMeta, error) {
	page = page.Normalize()
	if page.Sort == "" {
		page.Sort = "sequence"
	}
	query := r.db.WithContext(ctx).Model(&models.TahfidzMaterial{})
	if activeOnly {
		query = query.Where("is_active = true")
	}
	if search != "" {
		query = query.Where("(name ILIKE ? OR code ILIKE ?)", "%"+search+"%", "%"+search+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.TahfidzMaterial
	err := applyOrdering(query, page, map[string]string{"sequence": "sequence", "name": "name"}).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *AssessmentRepository) UpdateTahfidzMaterial(ctx context.Context, m *models.TahfidzMaterial) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *AssessmentRepository) DeleteTahfidzMaterial(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.TahfidzMaterial{}, "id = ?", id).Error
}

func (r *AssessmentRepository) CreateTahfidz(ctx context.Context, m *models.TahfidzAssessment) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *AssessmentRepository) CreateTahfidzBatch(ctx context.Context, rows []models.TahfidzAssessment) error {
	if len(rows) == 0 {
		return nil
	}
	return r.db.WithContext(ctx).CreateInBatches(&rows, 200).Error
}
func (r *AssessmentRepository) FindTahfidzByID(ctx context.Context, id uuid.UUID) (*models.TahfidzAssessment, error) {
	var m models.TahfidzAssessment
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *AssessmentRepository) UpdateTahfidz(ctx context.Context, m *models.TahfidzAssessment) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *AssessmentRepository) DeleteTahfidz(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.TahfidzAssessment{}, "id = ?", id).Error
}
func (r *AssessmentRepository) ListTahfidz(ctx context.Context, f AssessmentFilter) ([]models.TahfidzAssessment, PageMeta, error) {
	page := f.Page.Normalize()
	if page.Sort == "" {
		page.Sort, page.Order = "assessed_at", "DESC"
	}
	query := r.db.WithContext(ctx).Model(&models.TahfidzAssessment{})
	if f.StudentID != nil {
		query = query.Where("student_id = ?", *f.StudentID)
	}
	if f.TeacherID != nil {
		query = query.Where("teacher_id = ?", *f.TeacherID)
	}
	if f.GroupID != nil {
		query = query.Where("halaqoh_group_id = ?", *f.GroupID)
	}
	if f.YearID != nil {
		query = query.Where("academic_year_id = ?", *f.YearID)
	}
	if f.SemesterID != nil {
		query = query.Where("semester_id = ?", *f.SemesterID)
	}
	if f.Search != "" {
		query = query.Joins("JOIN students st ON st.id = tahfidz_assessments.student_id").Where("(st.full_name ILIKE ? OR st.nis ILIKE ?)", "%"+f.Search+"%", "%"+f.Search+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.TahfidzAssessment
	err := applyOrdering(query, page, map[string]string{"assessed_at": "tahfidz_assessments.assessed_at", "created_at": "tahfidz_assessments.created_at", "score": "tahfidz_assessments.score"}).Order("tahfidz_assessments.created_at DESC").Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}

// DateRange is shared by report/recap queries and keeps date boundaries inclusive.
type DateRange struct {
	Start *time.Time
	End   *time.Time
}

func normalizeAssessmentType(v string) string { return strings.ToUpper(strings.TrimSpace(v)) }
