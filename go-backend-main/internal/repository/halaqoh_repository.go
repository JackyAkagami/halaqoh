package repository

import (
	"context"
	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
)

type HalaqohRepository struct{ db *gorm.DB }

func NewHalaqohRepository(db *gorm.DB) *HalaqohRepository { return &HalaqohRepository{db: db} }
func (r *HalaqohRepository) CreateGroup(ctx context.Context, m *models.HalaqohGroup) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *HalaqohRepository) FindGroup(ctx context.Context, id uuid.UUID) (*models.HalaqohGroup, error) {
	var m models.HalaqohGroup
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *HalaqohRepository) ListGroups(ctx context.Context, teacherID *uuid.UUID, yearID, semesterID *uuid.UUID, page PageRequest, search string) ([]models.HalaqohGroup, PageMeta, error) {
	page = page.Normalize()
	query := r.db.WithContext(ctx).Model(&models.HalaqohGroup{})
	if teacherID != nil {
		query = query.Where("teacher_id = ?", *teacherID)
	}
	if yearID != nil {
		query = query.Where("academic_year_id = ?", *yearID)
	}
	if semesterID != nil {
		query = query.Where("semester_id = ?", *semesterID)
	}
	if search != "" {
		query = query.Where("name ILIKE ?", "%"+search+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.HalaqohGroup
	err := applyOrdering(query, page, map[string]string{"": "name", "name": "name", "created_at": "created_at"}).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *HalaqohRepository) UpdateGroup(ctx context.Context, m *models.HalaqohGroup) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *HalaqohRepository) DeleteGroup(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.HalaqohGroup{}, "id = ?", id).Error
}

func (r *HalaqohRepository) AddMember(ctx context.Context, m *models.HalaqohMember) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *HalaqohRepository) FindMember(ctx context.Context, groupID, studentID uuid.UUID) (*models.HalaqohMember, error) {
	var m models.HalaqohMember
	err := r.db.WithContext(ctx).Where("halaqoh_group_id = ? AND student_id = ? AND is_active = true", groupID, studentID).First(&m).Error
	return &m, err
}
func (r *HalaqohRepository) ListMembers(ctx context.Context, groupID uuid.UUID, page PageRequest, search string) ([]models.HalaqohMember, PageMeta, error) {
	page = page.Normalize()
	if page.Sort == "" {
		page.Sort = "joined_at"
	}
	query := r.db.WithContext(ctx).Model(&models.HalaqohMember{}).Where("halaqoh_group_id = ? AND halaqoh_members.is_active = true", groupID).Preload("Student")
	if search != "" {
		query = query.Joins("JOIN students ON students.id = halaqoh_members.student_id").Where("(students.full_name ILIKE ? OR students.nis ILIKE ?)", "%"+search+"%", "%"+search+"%")
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.HalaqohMember
	err := applyOrdering(query, page, map[string]string{"joined_at": "halaqoh_members.joined_at", "created_at": "halaqoh_members.created_at"}).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}
func (r *HalaqohRepository) RemoveMember(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Model(&models.HalaqohMember{}).Where("id = ?", id).Updates(map[string]interface{}{"is_active": false, "left_at": gorm.Expr("CURRENT_DATE")}).Error
}
