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

type StudentService struct{ repos *repository.Repositories }

func NewStudentService(repos *repository.Repositories) *StudentService {
	return &StudentService{repos: repos}
}

type StudentCommand struct {
	NIS, NISN, FullName, Gender, BirthPlace, Address, ParentName, ParentPhone string
	BirthDate                                                                 *string
	IsActive                                                                  *bool
}

func (s *StudentService) Create(ctx context.Context, actor Actor, cmd StudentCommand) (*models.Student, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	cmd.normalize()
	if err := cmd.validate(); err != nil {
		return nil, err
	}
	if _, err := s.repos.Students.FindByNIS(ctx, cmd.NIS); err == nil {
		return nil, ErrConflict
	} else if !errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, err
	}
	if cmd.NISN != "" {
		if _, err := s.repos.Students.FindByNISN(ctx, cmd.NISN); err == nil {
			return nil, ErrConflict
		} else if !errors.Is(err, gorm.ErrRecordNotFound) {
			return nil, err
		}
	}
	student, err := cmd.toModel()
	if err != nil {
		return nil, err
	}
	if err := s.repos.Students.Create(ctx, student); err != nil {
		return nil, err
	}
	return student, nil
}

func (s *StudentService) Get(ctx context.Context, actor Actor, id uuid.UUID) (*models.Student, error) {
	student, err := s.repos.Students.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil {
			return nil, ErrForbidden
		}
		ok, err := s.repos.Access.TeacherCanAccessStudentCurrently(ctx, *actor.TeacherID, id)
		if err != nil {
			return nil, err
		}
		if !ok {
			return nil, ErrForbidden
		}
	} else if err := requireRole(actor, models.RoleAdmin, models.RoleKepala); err != nil {
		return nil, err
	}
	return student, nil
}

func (s *StudentService) Update(ctx context.Context, actor Actor, id uuid.UUID, cmd StudentCommand) (*models.Student, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	cmd.normalize()
	if err := cmd.validate(); err != nil {
		return nil, err
	}
	student, err := s.repos.Students.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if student.NIS != cmd.NIS {
		if _, err := s.repos.Students.FindByNIS(ctx, cmd.NIS); err == nil {
			return nil, ErrConflict
		} else if !errors.Is(err, gorm.ErrRecordNotFound) {
			return nil, err
		}
	}
	if cmd.NISN != "" && student.NISN != cmd.NISN {
		if _, err := s.repos.Students.FindByNISN(ctx, cmd.NISN); err == nil {
			return nil, ErrConflict
		} else if !errors.Is(err, gorm.ErrRecordNotFound) {
			return nil, err
		}
	}
	updated, err := cmd.toModel()
	if err != nil {
		return nil, err
	}
	if cmd.IsActive == nil {
		updated.IsActive = student.IsActive
	}
	student.NIS, student.NISN = updated.NIS, updated.NISN
	student.FullName, student.Gender = updated.FullName, updated.Gender
	student.BirthPlace, student.BirthDate, student.Address = updated.BirthPlace, updated.BirthDate, updated.Address
	student.ParentName, student.ParentPhone, student.IsActive = updated.ParentName, updated.ParentPhone, updated.IsActive
	if err := s.repos.Students.Update(ctx, student); err != nil {
		return nil, err
	}
	return student, nil
}

func (s *StudentService) Deactivate(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	student, err := s.repos.Students.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	return s.repos.Students.Delete(ctx, student.ID)
}

func (s *StudentService) List(ctx context.Context, actor Actor, filter repository.StudentFilter) ([]models.Student, repository.PageMeta, error) {
	switch actor.Role {
	case models.RoleAdmin, models.RoleKepala:
	case models.RoleGuru:
		if actor.TeacherID == nil {
			return nil, repository.PageMeta{}, ErrForbidden
		}
		if filter.HalaqohID != nil {
			group, err := s.repos.Halaqoh.FindGroup(ctx, *filter.HalaqohID)
			if errors.Is(err, gorm.ErrRecordNotFound) {
				return nil, repository.PageMeta{}, ErrNotFound
			}
			if err != nil {
				return nil, repository.PageMeta{}, err
			}
			if group.TeacherID != *actor.TeacherID {
				return nil, repository.PageMeta{}, ErrForbidden
			}
		} else if filter.ClassID != nil {
			class, err := s.repos.Academic.FindClass(ctx, *filter.ClassID)
			if errors.Is(err, gorm.ErrRecordNotFound) {
				return nil, repository.PageMeta{}, ErrNotFound
			}
			if err != nil {
				return nil, repository.PageMeta{}, err
			}
			ok, err := s.repos.Access.TeacherOwnsClass(ctx, *actor.TeacherID, class.ID, class.AcademicYearID)
			if err != nil {
				return nil, repository.PageMeta{}, err
			}
			if !ok {
				return nil, repository.PageMeta{}, ErrForbidden
			}
		} else {
			return nil, repository.PageMeta{}, ErrForbidden
		}
	default:
		return nil, repository.PageMeta{}, ErrUnauthorized
	}
	return s.repos.Students.List(ctx, filter)
}

func (c *StudentCommand) normalize() {
	c.NIS = strings.TrimSpace(c.NIS)
	c.NISN = strings.TrimSpace(c.NISN)
	c.FullName = strings.TrimSpace(c.FullName)
	c.Gender = strings.ToUpper(strings.TrimSpace(c.Gender))
	c.BirthPlace = strings.TrimSpace(c.BirthPlace)
	c.Address = strings.TrimSpace(c.Address)
	c.ParentName = strings.TrimSpace(c.ParentName)
	c.ParentPhone = strings.TrimSpace(c.ParentPhone)
}
func (c StudentCommand) validate() error {
	if c.NIS == "" {
		return invalid("nis", "nis wajib diisi")
	}
	if c.FullName == "" {
		return invalid("full_name", "nama lengkap wajib diisi")
	}
	if c.Gender != "" && c.Gender != "LAKI_LAKI" && c.Gender != "PEREMPUAN" {
		return invalid("gender", "gender tidak valid")
	}
	return nil
}
func (c StudentCommand) toModel() (*models.Student, error) {
	active := true
	if c.IsActive != nil {
		active = *c.IsActive
	}
	var nisn *string
	if c.NISN != "" {
		n := c.NISN
		nisn = &n
	}
	m := &models.Student{NIS: c.NIS, FullName: c.FullName, BirthPlace: c.BirthPlace, Address: c.Address, ParentName: c.ParentName, ParentPhone: c.ParentPhone, IsActive: active}
	if nisn != nil {
		m.NISN = *nisn
	}
	if c.Gender != "" {
		gender := c.Gender
		m.Gender = &gender
	}
	if c.BirthDate != nil && *c.BirthDate != "" {
		parsed, err := time.Parse("2006-01-02", *c.BirthDate)
		if err != nil {
			return nil, invalid("birth_date", "format tanggal harus YYYY-MM-DD")
		}
		m.BirthDate = &parsed
	}
	return m, nil
}
