package repository

import (
	"context"
	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
)

type TeacherRepository struct{ db *gorm.DB }

func NewTeacherRepository(db *gorm.DB) *TeacherRepository { return &TeacherRepository{db: db} }
func (r *TeacherRepository) Create(ctx context.Context, m *models.Teacher) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *TeacherRepository) FindByID(ctx context.Context, id uuid.UUID) (*models.Teacher, error) {
	var m models.Teacher
	err := r.db.WithContext(ctx).Preload("User").First(&m, "id = ?", id).Error
	return &m, err
}
func (r *TeacherRepository) FindByUserID(ctx context.Context, id uuid.UUID) (*models.Teacher, error) {
	var m models.Teacher
	err := r.db.WithContext(ctx).Where("user_id = ?", id).First(&m).Error
	return &m, err
}
func (r *TeacherRepository) Update(ctx context.Context, m *models.Teacher) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *TeacherRepository) Delete(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.Teacher{}, "id = ?", id).Error
}

type AcademicRepository struct{ db *gorm.DB }

func NewAcademicRepository(db *gorm.DB) *AcademicRepository { return &AcademicRepository{db: db} }
func (r *AcademicRepository) CreateYear(ctx context.Context, m *models.AcademicYear) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *AcademicRepository) FindYear(ctx context.Context, id uuid.UUID) (*models.AcademicYear, error) {
	var m models.AcademicYear
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *AcademicRepository) ActiveYear(ctx context.Context) (*models.AcademicYear, error) {
	var m models.AcademicYear
	err := r.db.WithContext(ctx).Where("is_active = true").First(&m).Error
	return &m, err
}
func (r *AcademicRepository) ListYears(ctx context.Context, search string, page PageRequest) ([]models.AcademicYear, PageMeta, error) {
	page = page.Normalize()
	if page.Sort == "" {
		page.Sort, page.Order = "start_year", "DESC"
	}
	query := r.db.WithContext(ctx).Model(&models.AcademicYear{})
	if search != "" {
		query = query.Where("name ILIKE ?", "%"+search+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.AcademicYear
	err := applyOrdering(query, page, map[string]string{"start_year": "start_year", "name": "name"}).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *AcademicRepository) UpdateYear(ctx context.Context, m *models.AcademicYear) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *AcademicRepository) DeleteYear(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.AcademicYear{}, "id = ?", id).Error
}

func (r *AcademicRepository) CreateSemester(ctx context.Context, m *models.Semester) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *AcademicRepository) FindSemester(ctx context.Context, id uuid.UUID) (*models.Semester, error) {
	var m models.Semester
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *AcademicRepository) ListSemesters(ctx context.Context, yearID *uuid.UUID, search string, page PageRequest) ([]models.Semester, PageMeta, error) {
	page = page.Normalize()
	if page.Sort == "" {
		page.Sort = "start_date"
	}
	query := r.db.WithContext(ctx).Model(&models.Semester{})
	if yearID != nil {
		query = query.Where("academic_year_id = ?", *yearID)
	}
	if search != "" {
		query = query.Where("(name ILIKE ? OR code ILIKE ?)", "%"+search+"%", "%"+search+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.Semester
	err := applyOrdering(query, page, map[string]string{"start_date": "start_date", "name": "name"}).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *AcademicRepository) UpdateSemester(ctx context.Context, m *models.Semester) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *AcademicRepository) DeleteSemester(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.Semester{}, "id = ?", id).Error
}

func (r *AcademicRepository) CreateClass(ctx context.Context, m *models.Class) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *AcademicRepository) FindClass(ctx context.Context, id uuid.UUID) (*models.Class, error) {
	var m models.Class
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *AcademicRepository) ListClasses(ctx context.Context, yearID, homeroomTeacherID *uuid.UUID, search string, page PageRequest) ([]models.Class, PageMeta, error) {
	page = page.Normalize()
	query := r.db.WithContext(ctx).Model(&models.Class{})
	if yearID != nil {
		query = query.Where("academic_year_id = ?", *yearID)
	}
	if homeroomTeacherID != nil {
		query = query.Where("homeroom_teacher_id = ?", *homeroomTeacherID)
	}
	if search != "" {
		query = query.Where("(name ILIKE ? OR level ILIKE ?)", "%"+search+"%", "%"+search+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.Class
	err := applyOrdering(query, page, map[string]string{"": "name", "name": "name", "level": "level"}).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *AcademicRepository) UpdateClass(ctx context.Context, m *models.Class) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *AcademicRepository) DeleteClass(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.Class{}, "id = ?", id).Error
}

func (r *TeacherRepository) List(ctx context.Context, search string, active *bool, page PageRequest) ([]models.Teacher, PageMeta, error) {
	page = page.Normalize()
	query := r.db.WithContext(ctx).Model(&models.Teacher{})
	if search != "" {
		query = query.Where("(full_name ILIKE ? OR nip ILIKE ?)", "%"+search+"%", "%"+search+"%")
	}
	if active != nil {
		query = query.Where("is_active = ?", *active)
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.Teacher
	err := applyOrdering(query, page, map[string]string{"": "full_name", "name": "full_name", "created_at": "created_at"}).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
