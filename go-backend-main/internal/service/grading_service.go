package service

import (
	"context"
	"errors"
	"sort"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
)

type GradingResult struct {
	Score             float64 `json:"score"`
	Letter            string  `json:"letter"`
	Description       string  `json:"description"`
	PassingScore      float64 `json:"passing_score"`
	MeetsPassingScore bool    `json:"meets_passing_score"`
}

type GradingService struct{ repos *repository.Repositories }

type GradeScaleEngine struct{ scale models.GradeScale }

func NewGradeScaleEngine(scale models.GradeScale) GradeScaleEngine {
	return GradeScaleEngine{scale: scale}
}

func (e GradeScaleEngine) GetLetterGrade(score float64) (string, error) {
	return GetLetterGrade(score, e.scale)
}

func (e GradeScaleEngine) GetGradeDescription(score float64) (string, error) {
	return GetGradeDescription(score, e.scale)
}

func (e GradeScaleEngine) EvaluateScore(score float64) (GradingResult, error) {
	letter, err := e.GetLetterGrade(score)
	if err != nil {
		return GradingResult{}, err
	}
	description, err := e.GetGradeDescription(score)
	if err != nil {
		return GradingResult{}, err
	}
	return GradingResult{
		Score: score, Letter: letter, Description: description,
		PassingScore: e.scale.PassingScore, MeetsPassingScore: score >= e.scale.PassingScore,
	}, nil
}

func NewGradingService(repos *repository.Repositories) *GradingService {
	return &GradingService{repos: repos}
}

func (s *GradingService) Evaluate(ctx context.Context, academicYearID uuid.UUID, score float64) (GradingResult, error) {
	if score < 0 || score > 100 {
		return GradingResult{}, invalid("score", "nilai harus berada pada rentang 0 sampai 100")
	}
	scale, err := s.repos.GradeScales.FindForAcademicYear(ctx, academicYearID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return GradingResult{}, ErrNotFound
	}
	if err != nil {
		return GradingResult{}, err
	}
	return NewGradeScaleEngine(*scale).EvaluateScore(score)
}

// GetLetterGrade selects the configured band containing score. Bands use
// inclusive minimum and maximum boundaries; the database seed supplies
// decimal boundaries where needed (for example, 82.99 then 83).
func GetLetterGrade(score float64, scale models.GradeScale) (string, error) {
	band, err := findGradeBand(score, scale)
	if err != nil {
		return "", err
	}
	return band.Letter, nil
}

func GetGradeDescription(score float64, scale models.GradeScale) (string, error) {
	band, err := findGradeBand(score, scale)
	if err != nil {
		return "", err
	}
	return band.Description, nil
}

func findGradeBand(score float64, scale models.GradeScale) (*models.GradeScaleBand, error) {
	if score < 0 || score > 100 {
		return nil, invalid("score", "nilai harus berada pada rentang 0 sampai 100")
	}
	bands := append([]models.GradeScaleBand(nil), scale.Bands...)
	sort.Slice(bands, func(i, j int) bool { return bands[i].MinScore < bands[j].MinScore })
	if len(bands) == 0 {
		return nil, ErrNotFound
	}
	for i, band := range bands {
		if band.MinScore < 0 || band.MaxScore > 100 || band.MinScore > band.MaxScore {
			return nil, invalid("grade_scale", "rentang grade scale tidak valid")
		}
		if i > 0 && bands[i-1].MaxScore >= band.MinScore {
			return nil, invalid("grade_scale", "rentang grade scale saling tumpang tindih")
		}
	}
	for _, band := range bands {
		if score >= band.MinScore && score <= band.MaxScore {
			selected := band
			return &selected, nil
		}
	}
	return nil, invalid("score", "nilai tidak tercakup dalam grade scale")
}
