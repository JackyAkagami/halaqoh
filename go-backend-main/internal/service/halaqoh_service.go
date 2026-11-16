package service

import (
	"context"
	"errors"
	"strings"
	"time"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
)

type HalaqohService struct {
	repos *repository.Repositories
	tx    *repository.TransactionManager
}

func NewHalaqohService(repos *repository.Repositories, tx *repository.TransactionManager) *HalaqohService {
	return &HalaqohService{repos: repos, tx: tx}
}

type HalaqohCommand struct {
	Name           string
	TeacherID      uuid.UUID
	AcademicYearID uuid.UUID
	SemesterID     uuid.UUID
	Description    string
	IsActive       *bool
	StudentIDs     []uuid.UUID
}

func (s *HalaqohService) Create(ctx context.Context, actor Actor, cmd HalaqohCommand) (*models.HalaqohGroup, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	cmd.Name = strings.TrimSpace(cmd.Name)
	if cmd.Name == "" {
		return nil, invalid("name", "nama halaqoh wajib diisi")
	}
	teacher, err := s.repos.Teachers.FindByID(ctx, cmd.TeacherID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, invalid("teacher_id", "guru tidak ditemukan")
	}
	if err != nil {
		return nil, err
	}
	if !teacher.IsActive {
		return nil, invalid("teacher_id", "guru tidak aktif")
	}
	sem, err := s.repos.Academic.FindSemester(ctx, cmd.SemesterID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, invalid("semester_id", "semester tidak ditemukan")
	}
	if err != nil {
		return nil, err
	}
	if sem.AcademicYearID != cmd.AcademicYearID {
		return nil, invalid("academic_year_id", "tahun pelajaran tidak sesuai semester")
	}
	active := true
	if cmd.IsActive != nil {
		active = *cmd.IsActive
	}
	group := &models.HalaqohGroup{Name: cmd.Name, TeacherID: cmd.TeacherID, AcademicYearID: cmd.AcademicYearID, SemesterID: cmd.SemesterID, Description: cmd.Description, IsActive: active}
	err = s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		if err := repos.Halaqoh.CreateGroup(ctx, group); err != nil {
			return persistenceError(err)
		}
		for _, studentID := range cmd.StudentIDs {
			student, err := repos.Students.FindByID(ctx, studentID)
			if errors.Is(err, gorm.ErrRecordNotFound) {
				return invalid("student_ids", "siswa tidak ditemukan")
			}
			if err != nil {
				return err
			}
			if !student.IsActive {
				return invalid("student_ids", "siswa tidak aktif")
			}
			member := &models.HalaqohMember{HalaqohGroupID: group.ID, StudentID: studentID, JoinedAt: time.Now().UTC(), IsActive: true}
			if err := repos.Halaqoh.AddMember(ctx, member); err != nil {
				return persistenceError(err)
			}
		}
		return nil
	})
	if err != nil {
		return nil, err
	}
	return group, nil
}

func (s *HalaqohService) AddMembers(ctx context.Context, actor Actor, groupID uuid.UUID, studentIDs []uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return err
	}
	group, err := s.repos.Halaqoh.FindGroup(ctx, groupID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || group.TeacherID != *actor.TeacherID) {
		return ErrForbidden
	}
	if len(studentIDs) == 0 {
		return invalid("student_ids", "minimal satu siswa harus dikirim")
	}
	return s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		for _, id := range studentIDs {
			student, err := repos.Students.FindByID(ctx, id)
			if errors.Is(err, gorm.ErrRecordNotFound) {
				return invalid("student_ids", "siswa tidak ditemukan")
			}
			if err != nil {
				return err
			}
			if !student.IsActive {
				return invalid("student_ids", "siswa tidak aktif")
			}
			member := &models.HalaqohMember{HalaqohGroupID: groupID, StudentID: id, JoinedAt: time.Now().UTC(), IsActive: true}
			if err := repos.Halaqoh.AddMember(ctx, member); err != nil {
				return persistenceError(err)
			}
		}
		return nil
	})
}

func (s *HalaqohService) RemoveMember(ctx context.Context, actor Actor, groupID, studentID uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return err
	}
	group, err := s.repos.Halaqoh.FindGroup(ctx, groupID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || group.TeacherID != *actor.TeacherID) {
		return ErrForbidden
	}
	member, err := s.repos.Halaqoh.FindMember(ctx, groupID, studentID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	return s.repos.Halaqoh.RemoveMember(ctx, member.ID)
}

func (s *HalaqohService) List(ctx context.Context, actor Actor, yearID, semesterID *uuid.UUID, page repository.PageRequest, search string) ([]models.HalaqohGroup, repository.PageMeta, error) {
	var teacherID *uuid.UUID
	switch actor.Role {
	case models.RoleAdmin, models.RoleKepala:
	case models.RoleGuru:
		if actor.TeacherID == nil {
			return nil, repository.PageMeta{}, ErrForbidden
		}
		teacherID = actor.TeacherID
	default:
		return nil, repository.PageMeta{}, ErrUnauthorized
	}
	return s.repos.Halaqoh.ListGroups(ctx, teacherID, yearID, semesterID, page, search)
}

func (s *HalaqohService) Get(ctx context.Context, actor Actor, groupID uuid.UUID) (*models.HalaqohGroup, error) {
	group, err := s.repos.Halaqoh.FindGroup(ctx, groupID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil || group.TeacherID != *actor.TeacherID {
			return nil, ErrForbidden
		}
	} else if err := requireRole(actor, models.RoleAdmin, models.RoleKepala); err != nil {
		return nil, err
	}
	return group, nil
}

func (s *HalaqohService) ListMembers(ctx context.Context, actor Actor, groupID uuid.UUID, page repository.PageRequest, search string) ([]models.HalaqohMember, repository.PageMeta, error) {
	if _, err := s.Get(ctx, actor, groupID); err != nil {
		return nil, repository.PageMeta{}, err
	}
	return s.repos.Halaqoh.ListMembers(ctx, groupID, page, search)
}

func (s *HalaqohService) UpdateDetails(ctx context.Context, actor Actor, groupID uuid.UUID, name, description string, active *bool) (*models.HalaqohGroup, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	group, err := s.repos.Halaqoh.FindGroup(ctx, groupID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if strings.TrimSpace(name) == "" {
		return nil, invalid("name", "nama halaqoh wajib diisi")
	}
	group.Name, group.Description = strings.TrimSpace(name), description
	if active != nil {
		group.IsActive = *active
	}
	if err := s.repos.Halaqoh.UpdateGroup(ctx, group); err != nil {
		return nil, persistenceError(err)
	}
	return group, nil
}

func (s *HalaqohService) Deactivate(ctx context.Context, actor Actor, groupID uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	group, err := s.repos.Halaqoh.FindGroup(ctx, groupID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	return persistenceError(s.repos.Halaqoh.DeleteGroup(ctx, group.ID))
}
