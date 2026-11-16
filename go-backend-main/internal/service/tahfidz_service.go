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

type TahfidzService struct {
	repos             *repository.Repositories
	tx                *repository.TransactionManager
	assessmentContext *AssessmentService
}

func NewTahfidzService(repos *repository.Repositories, tx *repository.TransactionManager) *TahfidzService {
	return &TahfidzService{repos: repos, tx: tx, assessmentContext: NewAssessmentService(repos, tx)}
}

type TahfidzCommand struct {
	StudentID  string
	GroupID    string
	TeacherID  string
	MaterialID string
	Score      *float64
	Status     string
	Note       string
	AssessedAt string
}

func (s *TahfidzService) Create(ctx context.Context, actor Actor, cmd TahfidzCommand) (*models.TahfidzAssessment, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	m, err := s.build(ctx, s.repos, actor, cmd)
	if err != nil {
		return nil, err
	}
	if err := s.repos.Assessments.CreateTahfidz(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *TahfidzService) CreateBulk(ctx context.Context, actor Actor, commands []TahfidzCommand) ([]models.TahfidzAssessment, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	if len(commands) == 0 {
		return nil, invalid("assessments", "minimal satu penilaian harus dikirim")
	}
	var created []models.TahfidzAssessment
	err := s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		batch := make([]models.TahfidzAssessment, 0, len(commands))
		contextService := &AssessmentService{repos: repos, tx: s.tx}
		for i, cmd := range commands {
			m, err := s.buildWithContext(ctx, repos, contextService, actor, cmd)
			if err != nil {
				return fmt.Errorf("tahfidz_assessments[%d]: %w", i, err)
			}
			batch = append(batch, *m)
		}
		if err := repos.Assessments.CreateTahfidzBatch(ctx, batch); err != nil {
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

func (s *TahfidzService) Get(ctx context.Context, actor Actor, id uuid.UUID) (*models.TahfidzAssessment, error) {
	m, err := s.repos.Assessments.FindTahfidzByID(ctx, id)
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

func (s *TahfidzService) Update(ctx context.Context, actor Actor, id uuid.UUID, cmd TahfidzCommand) (*models.TahfidzAssessment, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	old, err := s.repos.Assessments.FindTahfidzByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || old.TeacherID != *actor.TeacherID) {
		return nil, ErrForbidden
	}
	m, err := s.build(ctx, s.repos, actor, cmd)
	if err != nil {
		return nil, err
	}
	m.ID, m.CreatedAt = old.ID, old.CreatedAt
	if err := s.repos.Assessments.UpdateTahfidz(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *TahfidzService) List(ctx context.Context, actor Actor, filter repository.AssessmentFilter) ([]models.TahfidzAssessment, repository.PageMeta, error) {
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
	return s.repos.Assessments.ListTahfidz(ctx, filter)
}

func (s *TahfidzService) Delete(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return err
	}
	m, err := s.repos.Assessments.FindTahfidzByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || m.TeacherID != *actor.TeacherID) {
		return ErrForbidden
	}
	return persistenceError(s.repos.Assessments.DeleteTahfidz(ctx, id))
}

func (s *TahfidzService) build(ctx context.Context, repos *repository.Repositories, actor Actor, cmd TahfidzCommand) (*models.TahfidzAssessment, error) {
	return s.buildWithContext(ctx, repos, s.assessmentContext, actor, cmd)
}

func (s *TahfidzService) buildWithContext(ctx context.Context, repos *repository.Repositories, access *AssessmentService, actor Actor, cmd TahfidzCommand) (*models.TahfidzAssessment, error) {
	studentID, err := uuid.Parse(cmd.StudentID)
	if err != nil {
		return nil, invalid("student_id", "UUID tidak valid")
	}
	groupID, err := uuid.Parse(cmd.GroupID)
	if err != nil {
		return nil, invalid("halaqoh_group_id", "UUID tidak valid")
	}
	materialID, err := uuid.Parse(cmd.MaterialID)
	if err != nil {
		return nil, invalid("tahfidz_material_id", "UUID tidak valid")
	}
	date, err := time.Parse("2006-01-02", cmd.AssessedAt)
	if err != nil {
		return nil, invalid("assessed_at", "format tanggal harus YYYY-MM-DD")
	}
	materialFound := false
	material, err := repos.Assessments.FindTahfidzMaterial(ctx, materialID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, invalid("tahfidz_material_id", "materi tahfidz tidak ditemukan")
	}
	if err != nil {
		return nil, err
	}
	materialFound = material.IsActive
	if !materialFound {
		return nil, invalid("tahfidz_material_id", "materi tahfidz tidak aktif")
	}
	status := cmd.Status
	switch status {
	case models.TahfidzNotStarted, models.TahfidzInProgress, models.TahfidzCompleted:
	default:
		return nil, invalid("status", "status tahfidz tidak valid")
	}
	if status == models.TahfidzNotStarted {
		if cmd.Score != nil {
			return nil, invalid("score", "nilai tidak boleh diisi untuk NOT_STARTED")
		}
	} else if cmd.Score == nil || *cmd.Score < 0 || *cmd.Score > 100 {
		return nil, invalid("score", "nilai wajib diisi dengan rentang 0 sampai 100")
	}
	group, semester, student, teacherID, err := access.assessmentContext(ctx, repos, actor, studentID, groupID, cmd.TeacherID, cmd.AssessedAt)
	if err != nil {
		return nil, err
	}
	if !student.IsActive {
		return nil, invalid("student_id", "siswa tidak aktif")
	}
	return &models.TahfidzAssessment{StudentID: studentID, TeacherID: teacherID, HalaqohGroupID: groupID, AcademicYearID: group.AcademicYearID, SemesterID: semester.ID, TahfidzMaterialID: materialID, Score: cmd.Score, Status: status, Note: cmd.Note, AssessedAt: date}, nil
}

func (s *TahfidzService) CreateMaterial(ctx context.Context, actor Actor, material *models.TahfidzMaterial) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	material.Code, material.Name = strings.ToUpper(strings.TrimSpace(material.Code)), strings.TrimSpace(material.Name)
	if material.Code == "" || material.Name == "" {
		return invalid("material", "kode dan nama materi wajib diisi")
	}
	if material.SurahNumber < 1 || material.SurahNumber > 114 {
		return invalid("surah_number", "nomor surah harus 1 sampai 114")
	}
	if material.Sequence < 0 {
		return invalid("sequence", "urutan tidak boleh negatif")
	}
	if material.AyatStart != nil && *material.AyatStart < 1 {
		return invalid("ayat_start", "ayat harus lebih besar dari nol")
	}
	if material.AyatEnd != nil && *material.AyatEnd < 1 {
		return invalid("ayat_end", "ayat harus lebih besar dari nol")
	}
	if material.AyatStart != nil && material.AyatEnd != nil && *material.AyatEnd < *material.AyatStart {
		return invalid("ayat_end", "ayat akhir sebelum ayat mulai")
	}
	material.IsActive = true
	if err := s.repos.Assessments.CreateTahfidzMaterial(ctx, material); err != nil {
		return persistenceError(err)
	}
	return nil
}

func (s *TahfidzService) ListMaterials(ctx context.Context, actor Actor, search string, page repository.PageRequest) ([]models.TahfidzMaterial, repository.PageMeta, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru, models.RoleKepala); err != nil {
		return nil, repository.PageMeta{}, err
	}
	return s.repos.Assessments.ListTahfidzMaterials(ctx, actor.Role != models.RoleAdmin, search, page)
}

func (s *TahfidzService) UpdateMaterial(ctx context.Context, actor Actor, id uuid.UUID, material *models.TahfidzMaterial) (*models.TahfidzMaterial, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	old, err := s.repos.Assessments.FindTahfidzMaterial(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	material.Code, material.Name = strings.ToUpper(strings.TrimSpace(material.Code)), strings.TrimSpace(material.Name)
	if material.Code == "" || material.Name == "" || material.SurahNumber < 1 || material.SurahNumber > 114 || material.Sequence < 0 {
		return nil, invalid("material", "data materi tahfidz tidak valid")
	}
	if material.AyatStart != nil && material.AyatEnd != nil && *material.AyatEnd < *material.AyatStart {
		return nil, invalid("ayat_end", "ayat akhir sebelum ayat mulai")
	}
	material.ID, material.CreatedAt, material.IsActive = old.ID, old.CreatedAt, old.IsActive
	if err := s.repos.Assessments.UpdateTahfidzMaterial(ctx, material); err != nil {
		return nil, persistenceError(err)
	}
	return material, nil
}

func (s *TahfidzService) DeactivateMaterial(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	m, err := s.repos.Assessments.FindTahfidzMaterial(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	return persistenceError(s.repos.Assessments.DeleteTahfidzMaterial(ctx, m.ID))
}
