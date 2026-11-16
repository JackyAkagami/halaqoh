package service

import (
	"context"
	"errors"
	"strings"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
)

type TeacherService struct{ repos *repository.Repositories }

func NewTeacherService(repos *repository.Repositories) *TeacherService {
	return &TeacherService{repos: repos}
}

type TeacherCommand struct {
	UserID               string
	NIP, FullName, Phone string
	IsActive             *bool
}

func (s *TeacherService) Create(ctx context.Context, actor Actor, cmd TeacherCommand) (*models.Teacher, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	userID, err := uuid.Parse(cmd.UserID)
	if err != nil {
		return nil, invalid("user_id", "UUID tidak valid")
	}
	user, err := s.repos.Users.FindByID(ctx, userID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if user.Role != models.RoleGuru {
		return nil, invalid("user_id", "akun guru harus memiliki role GURU")
	}
	if !user.IsActive {
		return nil, invalid("user_id", "akun guru tidak aktif")
	}
	if _, err := s.repos.Teachers.FindByUserID(ctx, userID); err == nil {
		return nil, ErrConflict
	} else if !errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, err
	}
	name := strings.TrimSpace(cmd.FullName)
	if name == "" {
		return nil, invalid("full_name", "nama lengkap wajib diisi")
	}
	active := true
	if cmd.IsActive != nil {
		active = *cmd.IsActive
	}
	m := &models.Teacher{UserID: userID, NIP: strings.TrimSpace(cmd.NIP), FullName: name, Phone: strings.TrimSpace(cmd.Phone), IsActive: active}
	if err := s.repos.Teachers.Create(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *TeacherService) Get(ctx context.Context, actor Actor, id uuid.UUID) (*models.Teacher, error) {
	m, err := s.repos.Teachers.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil || *actor.TeacherID != id {
			return nil, ErrForbidden
		}
	} else if err := requireRole(actor, models.RoleAdmin, models.RoleKepala); err != nil {
		return nil, err
	}
	return m, nil
}

func (s *TeacherService) List(ctx context.Context, actor Actor, search string, active *bool, page repository.PageRequest) ([]models.Teacher, repository.PageMeta, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleKepala); err != nil {
		return nil, repository.PageMeta{}, err
	}
	return s.repos.Teachers.List(ctx, search, active, page)
}

func (s *TeacherService) Update(ctx context.Context, actor Actor, id uuid.UUID, cmd TeacherCommand) (*models.Teacher, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	m, err := s.repos.Teachers.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if cmd.UserID != "" && cmd.UserID != m.UserID.String() {
		return nil, invalid("user_id", "user_id profil guru tidak dapat diganti")
	}
	if strings.TrimSpace(cmd.FullName) == "" {
		return nil, invalid("full_name", "nama lengkap wajib diisi")
	}
	m.NIP, m.FullName, m.Phone = strings.TrimSpace(cmd.NIP), strings.TrimSpace(cmd.FullName), strings.TrimSpace(cmd.Phone)
	if cmd.IsActive != nil {
		m.IsActive = *cmd.IsActive
	}
	if err := s.repos.Teachers.Update(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *TeacherService) Deactivate(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	m, err := s.repos.Teachers.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	return persistenceError(s.repos.Teachers.Delete(ctx, m.ID))
}
