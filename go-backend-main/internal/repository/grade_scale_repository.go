package repository

import (
	"context"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
)

type GradeScaleRepository struct{ db *gorm.DB }

func NewGradeScaleRepository(db *gorm.DB) *GradeScaleRepository {
	return &GradeScaleRepository{db: db}
}

// FindForAcademicYear prefers a year-specific default and falls back to the
// global default. Historical periods therefore keep using their own scale.
func (r *GradeScaleRepository) FindForAcademicYear(ctx context.Context, yearID uuid.UUID) (*models.GradeScale, error) {
	var scale models.GradeScale
	err := r.db.WithContext(ctx).Preload("Bands", func(db *gorm.DB) *gorm.DB {
		return db.Order("min_score DESC")
	}).Where("academic_year_id = ? AND is_default = true", yearID).First(&scale).Error
	if err == nil {
		return &scale, nil
	}
	if err != gorm.ErrRecordNotFound {
		return nil, err
	}
	err = r.db.WithContext(ctx).Preload("Bands", func(db *gorm.DB) *gorm.DB {
		return db.Order("min_score DESC")
	}).Where("academic_year_id IS NULL AND is_default = true").First(&scale).Error
	return &scale, err
}
