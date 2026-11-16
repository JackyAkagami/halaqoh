package repository

import (
	"context"
	"strings"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
)

type StudentFilter struct {
	Search    string
	ClassID   *uuid.UUID
	HalaqohID *uuid.UUID
	Active    *bool
	Page      PageRequest
}

type StudentRepository struct{ db *gorm.DB }

func NewStudentRepository(db *gorm.DB) *StudentRepository { return &StudentRepository{db: db} }

func (r *StudentRepository) Create(ctx context.Context, student *models.Student) error {
	return r.db.WithContext(ctx).Create(student).Error
}

func (r *StudentRepository) FindByID(ctx context.Context, id uuid.UUID) (*models.Student, error) {
	var student models.Student
	if err := r.db.WithContext(ctx).First(&student, "id = ?", id).Error; err != nil {
		return nil, err
	}
	return &student, nil
}

func (r *StudentRepository) FindByNIS(ctx context.Context, nis string) (*models.Student, error) {
	var student models.Student
	if err := r.db.WithContext(ctx).Where("nis = ?", nis).First(&student).Error; err != nil {
		return nil, err
	}
	return &student, nil
}

func (r *StudentRepository) FindByNISN(ctx context.Context, nisn string) (*models.Student, error) {
	var student models.Student
	if err := r.db.WithContext(ctx).Where("nisn = ?", nisn).First(&student).Error; err != nil {
		return nil, err
	}
	return &student, nil
}

func (r *StudentRepository) Update(ctx context.Context, student *models.Student) error {
	return r.db.WithContext(ctx).Save(student).Error
}

func (r *StudentRepository) Delete(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.Student{}, "id = ?", id).Error
}

func (r *StudentRepository) List(ctx context.Context, filter StudentFilter) ([]models.Student, PageMeta, error) {
	page := filter.Page.Normalize()
	query := r.db.WithContext(ctx).Model(&models.Student{})
	if filter.ClassID != nil {
		query = query.Joins("JOIN student_class_enrollments sce ON sce.student_id = students.id AND sce.class_id = ?", *filter.ClassID)
	}
	if filter.HalaqohID != nil {
		query = query.Joins("JOIN halaqoh_members hm ON hm.student_id = students.id AND hm.halaqoh_group_id = ? AND hm.is_active = true", *filter.HalaqohID)
	}
	if term := strings.TrimSpace(filter.Search); term != "" {
		like := "%" + term + "%"
		query = query.Where("(students.full_name ILIKE ? OR students.nis ILIKE ? OR students.nisn ILIKE ?)", like, like, like)
	}
	if filter.Active != nil {
		query = query.Where("students.is_active = ?", *filter.Active)
	}

	var total int64
	if err := query.Distinct("students.id").Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	allowed := map[string]string{"": "students.full_name", "name": "students.full_name", "nis": "students.nis", "created_at": "students.created_at"}
	var students []models.Student
	err := applyOrdering(query, page, allowed).
		Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Distinct("students.*").Find(&students).Error
	return students, NewPageMeta(page, total), err
}

func (r *StudentRepository) CreateClassEnrollment(ctx context.Context, enrollment *models.StudentClassEnrollment) error {
	return r.db.WithContext(ctx).Create(enrollment).Error
}

func (r *StudentRepository) FindClassEnrollment(ctx context.Context, studentID, academicYearID uuid.UUID) (*models.StudentClassEnrollment, error) {
	var enrollment models.StudentClassEnrollment
	if err := r.db.WithContext(ctx).Where("student_id = ? AND academic_year_id = ?", studentID, academicYearID).First(&enrollment).Error; err != nil {
		return nil, err
	}
	return &enrollment, nil
}
