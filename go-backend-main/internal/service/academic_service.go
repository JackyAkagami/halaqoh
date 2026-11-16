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

type AcademicService struct {
	repos *repository.Repositories
	tx    *repository.TransactionManager
}

func NewAcademicService(repos *repository.Repositories, tx *repository.TransactionManager) *AcademicService {
	return &AcademicService{repos: repos, tx: tx}
}

type AcademicYearCommand struct {
	Name               string
	StartYear, EndYear int
	IsActive           bool
}
type SemesterCommand struct{ AcademicYearID, Name, Code, StartDate, EndDate string }
type ClassCommand struct {
	Name, Level       string
	AcademicYearID    string
	HomeroomTeacherID *string
}

func (s *AcademicService) CreateYear(ctx context.Context, actor Actor, cmd AcademicYearCommand) (*models.AcademicYear, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	cmd.Name = strings.TrimSpace(cmd.Name)
	if cmd.Name == "" || cmd.StartYear < 1900 || cmd.EndYear != cmd.StartYear+1 {
		return nil, invalid("academic_year", "nama dan rentang tahun pelajaran tidak valid")
	}
	m := &models.AcademicYear{Name: cmd.Name, StartYear: cmd.StartYear, EndYear: cmd.EndYear, IsActive: false}
	err := s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		if err := repos.Academic.CreateYear(ctx, m); err != nil {
			return persistenceError(err)
		}
		if cmd.IsActive {
			return activateYearInRepositories(ctx, repos, m.ID)
		}
		return nil
	})
	if err != nil {
		return nil, err
	}
	m.IsActive = cmd.IsActive
	return m, nil
}

func (s *AcademicService) ActivateYear(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	return s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error { return activateYearInRepositories(ctx, repos, id) })
}

func (s *AcademicService) UpdateYear(ctx context.Context, actor Actor, id uuid.UUID, cmd AcademicYearCommand) (*models.AcademicYear, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	if cmd.EndYear != cmd.StartYear+1 || strings.TrimSpace(cmd.Name) == "" {
		return nil, invalid("academic_year", "nama dan rentang tahun pelajaran tidak valid")
	}
	var m *models.AcademicYear
	err := s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		var err error
		m, err = repos.Academic.FindYear(ctx, id)
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return ErrNotFound
		}
		if err != nil {
			return err
		}
		m.Name, m.StartYear, m.EndYear = strings.TrimSpace(cmd.Name), cmd.StartYear, cmd.EndYear
		if err := repos.Academic.UpdateYear(ctx, m); err != nil {
			return persistenceError(err)
		}
		if cmd.IsActive {
			return activateYearInRepositories(ctx, repos, id)
		}
		return nil
	})
	if err != nil {
		return nil, err
	}
	return m, nil
}

func (s *AcademicService) ListYears(ctx context.Context, actor Actor, search string, page repository.PageRequest) ([]models.AcademicYear, repository.PageMeta, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru, models.RoleKepala); err != nil {
		return nil, repository.PageMeta{}, err
	}
	return s.repos.Academic.ListYears(ctx, search, page)
}

func (s *AcademicService) GetYear(ctx context.Context, actor Actor, id uuid.UUID) (*models.AcademicYear, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru, models.RoleKepala); err != nil {
		return nil, err
	}
	m, err := s.repos.Academic.FindYear(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	return m, err
}

func (s *AcademicService) DeleteYear(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	year, err := s.repos.Academic.FindYear(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	if year.IsActive {
		return fmt.Errorf("%w: tahun pelajaran aktif tidak dapat dihapus", ErrConflict)
	}
	return persistenceError(s.repos.Academic.DeleteYear(ctx, id))
}

func (s *AcademicService) CreateSemester(ctx context.Context, actor Actor, cmd SemesterCommand) (*models.Semester, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	m, err := s.buildSemester(ctx, cmd)
	if err != nil {
		return nil, err
	}
	if err := s.repos.Academic.CreateSemester(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AcademicService) UpdateSemester(ctx context.Context, actor Actor, id uuid.UUID, cmd SemesterCommand) (*models.Semester, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	old, err := s.repos.Academic.FindSemester(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	m, err := s.buildSemester(ctx, cmd)
	if err != nil {
		return nil, err
	}
	if old.AcademicYearID != m.AcademicYearID {
		return nil, invalid("academic_year_id", "semester yang telah dibuat tidak dapat dipindahkan ke tahun lain")
	}
	m.ID, m.CreatedAt = old.ID, old.CreatedAt
	if err := s.repos.Academic.UpdateSemester(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AcademicService) ListSemesters(ctx context.Context, actor Actor, yearID *uuid.UUID, search string, page repository.PageRequest) ([]models.Semester, repository.PageMeta, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru, models.RoleKepala); err != nil {
		return nil, repository.PageMeta{}, err
	}
	return s.repos.Academic.ListSemesters(ctx, yearID, search, page)
}

func (s *AcademicService) GetSemester(ctx context.Context, actor Actor, id uuid.UUID) (*models.Semester, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru, models.RoleKepala); err != nil {
		return nil, err
	}
	m, err := s.repos.Academic.FindSemester(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	return m, err
}

func (s *AcademicService) DeleteSemester(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	if _, err := s.repos.Academic.FindSemester(ctx, id); errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	} else if err != nil {
		return err
	}
	return persistenceError(s.repos.Academic.DeleteSemester(ctx, id))
}

func (s *AcademicService) buildSemester(ctx context.Context, cmd SemesterCommand) (*models.Semester, error) {
	yearID, err := uuid.Parse(cmd.AcademicYearID)
	if err != nil {
		return nil, invalid("academic_year_id", "UUID tidak valid")
	}
	year, err := s.repos.Academic.FindYear(ctx, yearID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	start, err := time.Parse("2006-01-02", cmd.StartDate)
	if err != nil {
		return nil, invalid("start_date", "format tanggal harus YYYY-MM-DD")
	}
	end, err := time.Parse("2006-01-02", cmd.EndDate)
	if err != nil {
		return nil, invalid("end_date", "format tanggal harus YYYY-MM-DD")
	}
	if end.Before(start) || start.Year() < year.StartYear || end.Year() > year.EndYear {
		return nil, invalid("date_range", "tanggal semester tidak sesuai tahun pelajaran")
	}
	if strings.TrimSpace(cmd.Name) == "" || strings.TrimSpace(cmd.Code) == "" {
		return nil, invalid("semester", "nama dan kode wajib diisi")
	}
	return &models.Semester{AcademicYearID: yearID, Name: strings.TrimSpace(cmd.Name), Code: strings.TrimSpace(cmd.Code), StartDate: start, EndDate: end}, nil
}

func (s *AcademicService) CreateClass(ctx context.Context, actor Actor, cmd ClassCommand) (*models.Class, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	m, err := s.buildClass(ctx, cmd)
	if err != nil {
		return nil, err
	}
	if err := s.repos.Academic.CreateClass(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AcademicService) UpdateClass(ctx context.Context, actor Actor, id uuid.UUID, cmd ClassCommand) (*models.Class, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	old, err := s.repos.Academic.FindClass(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	m, err := s.buildClass(ctx, cmd)
	if err != nil {
		return nil, err
	}
	m.ID, m.CreatedAt = old.ID, old.CreatedAt
	if err := s.repos.Academic.UpdateClass(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AcademicService) ListClasses(ctx context.Context, actor Actor, yearID *uuid.UUID, search string, page repository.PageRequest) ([]models.Class, repository.PageMeta, error) {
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
	return s.repos.Academic.ListClasses(ctx, yearID, teacherID, search, page)
}

func (s *AcademicService) GetClass(ctx context.Context, actor Actor, id uuid.UUID) (*models.Class, error) {
	class, err := s.repos.Academic.FindClass(ctx, id)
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
		ok, err := s.repos.Access.TeacherOwnsClass(ctx, *actor.TeacherID, class.ID, class.AcademicYearID)
		if err != nil {
			return nil, err
		}
		if !ok {
			return nil, ErrForbidden
		}
	} else if err := requireRole(actor, models.RoleAdmin, models.RoleKepala); err != nil {
		return nil, err
	}
	return class, nil
}

func (s *AcademicService) AssignStudentClass(ctx context.Context, actor Actor, studentID, classID, yearID uuid.UUID, start time.Time) (*models.StudentClassEnrollment, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	student, err := s.repos.Students.FindByID(ctx, studentID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if !student.IsActive {
		return nil, invalid("student_id", "siswa tidak aktif")
	}
	class, err := s.repos.Academic.FindClass(ctx, classID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if class.AcademicYearID != yearID {
		return nil, invalid("academic_year_id", "kelas tidak berada pada tahun pelajaran tersebut")
	}
	if start.IsZero() {
		start = time.Now().UTC()
	}
	if _, err := s.repos.Academic.FindYear(ctx, yearID); errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	} else if err != nil {
		return nil, err
	}
	enrollment := &models.StudentClassEnrollment{StudentID: studentID, ClassID: classID, AcademicYearID: yearID, StartDate: start}
	if err := s.repos.Students.CreateClassEnrollment(ctx, enrollment); err != nil {
		return nil, persistenceError(err)
	}
	return enrollment, nil
}

func (s *AcademicService) DeleteClass(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	if _, err := s.repos.Academic.FindClass(ctx, id); errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	} else if err != nil {
		return err
	}
	return persistenceError(s.repos.Academic.DeleteClass(ctx, id))
}

func (s *AcademicService) buildClass(ctx context.Context, cmd ClassCommand) (*models.Class, error) {
	yearID, err := uuid.Parse(cmd.AcademicYearID)
	if err != nil {
		return nil, invalid("academic_year_id", "UUID tidak valid")
	}
	if _, err := s.repos.Academic.FindYear(ctx, yearID); errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	} else if err != nil {
		return nil, err
	}
	name, level := strings.TrimSpace(cmd.Name), strings.TrimSpace(cmd.Level)
	if name == "" || level == "" {
		return nil, invalid("class", "nama kelas dan tingkat wajib diisi")
	}
	m := &models.Class{Name: name, Level: level, AcademicYearID: yearID}
	if cmd.HomeroomTeacherID != nil && strings.TrimSpace(*cmd.HomeroomTeacherID) != "" {
		id, err := uuid.Parse(*cmd.HomeroomTeacherID)
		if err != nil {
			return nil, invalid("homeroom_teacher_id", "UUID tidak valid")
		}
		teacher, err := s.repos.Teachers.FindByID(ctx, id)
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return nil, ErrNotFound
		}
		if err != nil {
			return nil, err
		}
		if !teacher.IsActive {
			return nil, invalid("homeroom_teacher_id", "guru tidak aktif")
		}
		m.HomeroomTeacherID = &id
	}
	return m, nil
}

func activateYearInRepositories(ctx context.Context, repos *repository.Repositories, id uuid.UUID) error {
	target, err := repos.Academic.FindYear(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	years, _, err := repos.Academic.ListYears(ctx, "", repository.PageRequest{Page: 1, Limit: repository.MaxLimit})
	if err != nil {
		return err
	}
	for _, year := range years {
		if year.IsActive && year.ID != target.ID {
			year.IsActive = false
			if err := repos.Academic.UpdateYear(ctx, &year); err != nil {
				return persistenceError(err)
			}
		}
	}
	target.IsActive = true
	return persistenceError(repos.Academic.UpdateYear(ctx, target))
}
