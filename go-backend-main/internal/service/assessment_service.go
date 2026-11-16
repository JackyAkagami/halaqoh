package service

import (
	"context"
	"errors"
	"fmt"
	"strings"
	"time"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
)

type AssessmentService struct {
	repos *repository.Repositories
	tx    *repository.TransactionManager
}

func NewAssessmentService(repos *repository.Repositories, tx *repository.TransactionManager) *AssessmentService {
	return &AssessmentService{repos: repos, tx: tx}
}

type AssessmentCommand struct {
	StudentID  string
	GroupID    string
	TeacherID  string
	CategoryID string
	Score      float64
	Note       string
	AssessedAt string
}

func (s *AssessmentService) Create(ctx context.Context, actor Actor, cmd AssessmentCommand) (*models.StudentAssessment, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	m, err := s.buildTahsin(ctx, s.repos, actor, cmd)
	if err != nil {
		return nil, err
	}
	if err := s.repos.Assessments.Create(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AssessmentService) CreateBulk(ctx context.Context, actor Actor, commands []AssessmentCommand) ([]models.StudentAssessment, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	if len(commands) == 0 {
		return nil, invalid("assessments", "minimal satu penilaian harus dikirim")
	}
	var created []models.StudentAssessment
	err := s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		batch := make([]models.StudentAssessment, 0, len(commands))
		for i, cmd := range commands {
			m, err := s.buildTahsin(ctx, repos, actor, cmd)
			if err != nil {
				return fmt.Errorf("assessments[%d]: %w", i, err)
			}
			batch = append(batch, *m)
		}
		if err := repos.Assessments.CreateBatch(ctx, batch); err != nil {
			return persistenceError(err)
		}
		created = batch
		return nil
	})
	if err != nil {
		return nil, err
	}
	return created, nil
}

func (s *AssessmentService) Get(ctx context.Context, actor Actor, id uuid.UUID) (*models.StudentAssessment, error) {
	m, err := s.repos.Assessments.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil || m.TeacherID != *actor.TeacherID {
			return nil, ErrForbidden
		}
	} else if err := requireRole(actor, models.RoleAdmin, models.RoleKepala); err != nil {
		return nil, err
	}
	return m, nil
}

func (s *AssessmentService) Update(ctx context.Context, actor Actor, id uuid.UUID, cmd AssessmentCommand) (*models.StudentAssessment, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	old, err := s.repos.Assessments.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || old.TeacherID != *actor.TeacherID) {
		return nil, ErrForbidden
	}
	m, err := s.buildTahsin(ctx, s.repos, actor, cmd)
	if err != nil {
		return nil, err
	}
	m.ID, m.CreatedAt = old.ID, old.CreatedAt
	if err := s.repos.Assessments.Update(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AssessmentService) List(ctx context.Context, actor Actor, filter repository.AssessmentFilter) ([]models.StudentAssessment, repository.PageMeta, error) {
	switch actor.Role {
	case models.RoleAdmin, models.RoleKepala:
	case models.RoleGuru:
		if actor.TeacherID == nil {
			return nil, repository.PageMeta{}, ErrForbidden
		}
		filter.TeacherID = actor.TeacherID
	default:
		return nil, repository.PageMeta{}, ErrUnauthorized
	}
	return s.repos.Assessments.List(ctx, filter)
}

func (s *AssessmentService) Delete(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return err
	}
	m, err := s.repos.Assessments.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || m.TeacherID != *actor.TeacherID) {
		return ErrForbidden
	}
	return persistenceError(s.repos.Assessments.Delete(ctx, id))
}

func (s *AssessmentService) ListCategories(ctx context.Context, actor Actor, kind, search string, page repository.PageRequest) ([]models.AssessmentCategory, repository.PageMeta, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru, models.RoleKepala); err != nil {
		return nil, repository.PageMeta{}, err
	}
	rows, meta, err := s.repos.Assessments.ListCategories(ctx, kind, actor.Role != models.RoleAdmin, search, page)
	return rows, meta, err
}

func (s *AssessmentService) CreateCategory(ctx context.Context, actor Actor, cmd CategoryCommand) (*models.AssessmentCategory, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	m, err := cmd.model()
	if err != nil {
		return nil, err
	}
	if err := s.repos.Assessments.CreateCategory(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AssessmentService) UpdateCategory(ctx context.Context, actor Actor, id uuid.UUID, cmd CategoryCommand) (*models.AssessmentCategory, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	old, err := s.repos.Assessments.FindCategory(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	m, err := cmd.model()
	if err != nil {
		return nil, err
	}
	if cmd.IsActive == nil {
		m.IsActive = old.IsActive
	}
	m.ID, m.CreatedAt = old.ID, old.CreatedAt
	if err := s.repos.Assessments.UpdateCategory(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AssessmentService) DeleteCategory(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	if _, err := s.repos.Assessments.FindCategory(ctx, id); errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	} else if err != nil {
		return err
	}
	return persistenceError(s.repos.Assessments.DeleteCategory(ctx, id))
}

type CategoryCommand struct {
	Code, Name, Type, Description string
	MinScore, MaxScore            float64
	Sequence                      int
	IsActive                      *bool
}

func (c CategoryCommand) model() (*models.AssessmentCategory, error) {
	c.Code, c.Name = strings.TrimSpace(c.Code), strings.TrimSpace(c.Name)
	if c.Code == "" || c.Name == "" {
		return nil, invalid("category", "kode dan nama kategori wajib diisi")
	}
	c.Code, c.Type = strings.ToUpper(strings.TrimSpace(c.Code)), strings.ToUpper(strings.TrimSpace(c.Type))
	switch c.Type {
	case models.AssessmentTahsin, models.AssessmentTahfidz, models.AssessmentAttitude:
	default:
		return nil, invalid("type", "jenis kategori tidak valid")
	}
	if c.MaxScore == 0 {
		c.MaxScore = 100
	}
	if c.MinScore < 0 || c.MaxScore > 100 || c.MaxScore < c.MinScore {
		return nil, invalid("score_range", "rentang nilai kategori tidak valid")
	}
	active := true
	if c.IsActive != nil {
		active = *c.IsActive
	}
	return &models.AssessmentCategory{Code: c.Code, Name: c.Name, Type: c.Type, Description: c.Description, MinScore: c.MinScore, MaxScore: c.MaxScore, Sequence: c.Sequence, IsActive: active}, nil
}

func (s *AssessmentService) buildTahsin(ctx context.Context, repos *repository.Repositories, actor Actor, cmd AssessmentCommand) (*models.StudentAssessment, error) {
	if cmd.Score < 0 || cmd.Score > 100 {
		return nil, invalid("score", "nilai harus berada pada rentang 0 sampai 100")
	}
	studentID, err := uuid.Parse(cmd.StudentID)
	if err != nil {
		return nil, invalid("student_id", "UUID tidak valid")
	}
	groupID, err := uuid.Parse(cmd.GroupID)
	if err != nil {
		return nil, invalid("halaqoh_group_id", "UUID tidak valid")
	}
	categoryID, err := uuid.Parse(cmd.CategoryID)
	if err != nil {
		return nil, invalid("assessment_category_id", "UUID tidak valid")
	}
	date, err := time.Parse("2006-01-02", cmd.AssessedAt)
	if err != nil {
		return nil, invalid("assessed_at", "format tanggal harus YYYY-MM-DD")
	}
	category, err := repos.Assessments.FindCategory(ctx, categoryID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if !category.IsActive || category.Type != models.AssessmentTahsin {
		return nil, invalid("assessment_category_id", "kategori aktif TAHSIN diperlukan")
	}
	if cmd.Score < category.MinScore || cmd.Score > category.MaxScore {
		return nil, invalid("score", "nilai di luar rentang kategori")
	}
	group, semester, student, teacherID, err := s.assessmentContext(ctx, repos, actor, studentID, groupID, cmd.TeacherID, cmd.AssessedAt)
	if err != nil {
		return nil, err
	}
	if !student.IsActive {
		return nil, invalid("student_id", "siswa tidak aktif")
	}
	return &models.StudentAssessment{StudentID: studentID, TeacherID: teacherID, HalaqohGroupID: groupID, AcademicYearID: group.AcademicYearID, SemesterID: semester.ID, AssessmentCategoryID: categoryID, Score: cmd.Score, Note: cmd.Note, AssessedAt: date}, nil
}

func (s *AssessmentService) assessmentContext(ctx context.Context, repos *repository.Repositories, actor Actor, studentID, groupID uuid.UUID, requestedTeacherID, assessedAt string) (*models.HalaqohGroup, *models.Semester, *models.Student, uuid.UUID, error) {
	date, err := time.Parse("2006-01-02", assessedAt)
	if err != nil {
		return nil, nil, nil, uuid.Nil, invalid("assessed_at", "format tanggal harus YYYY-MM-DD")
	}
	group, err := repos.Halaqoh.FindGroup(ctx, groupID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, nil, nil, uuid.Nil, ErrNotFound
	}
	if err != nil {
		return nil, nil, nil, uuid.Nil, err
	}
	semester, err := repos.Academic.FindSemester(ctx, group.SemesterID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, nil, nil, uuid.Nil, ErrNotFound
	}
	if err != nil {
		return nil, nil, nil, uuid.Nil, err
	}
	if semester.AcademicYearID != group.AcademicYearID {
		return nil, nil, nil, uuid.Nil, invalid("semester_id", "semester dan tahun pelajaran tidak cocok")
	}
	if date.Before(semester.StartDate) || date.After(semester.EndDate) {
		return nil, nil, nil, uuid.Nil, invalid("assessed_at", "tanggal di luar rentang semester")
	}
	student, err := repos.Students.FindByID(ctx, studentID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, nil, nil, uuid.Nil, ErrNotFound
	}
	if err != nil {
		return nil, nil, nil, uuid.Nil, err
	}
	var teacherID uuid.UUID
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil {
			return nil, nil, nil, uuid.Nil, ErrForbidden
		}
		teacherID = *actor.TeacherID
		if err := canWriteStudentInGroup(ctx, repos, actor, studentID, groupID, group.AcademicYearID, group.SemesterID); err != nil {
			return nil, nil, nil, uuid.Nil, err
		}
	} else {
		teacherID = group.TeacherID
		if requestedTeacherID != "" {
			requestedID, parseErr := uuid.Parse(requestedTeacherID)
			if parseErr != nil {
				return nil, nil, nil, uuid.Nil, invalid("teacher_id", "UUID guru tidak valid")
			}
			if requestedID != group.TeacherID {
				return nil, nil, nil, uuid.Nil, invalid("teacher_id", "guru harus sesuai pembimbing halaqoh")
			}
		}
	}
	return group, semester, student, teacherID, nil
}
