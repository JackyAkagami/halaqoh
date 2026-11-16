package service

import (
	"context"
	"errors"
	"fmt"
	"time"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
)

type AttendanceService struct {
	repos *repository.Repositories
	tx    *repository.TransactionManager
}

func NewAttendanceService(repos *repository.Repositories, tx *repository.TransactionManager) *AttendanceService {
	return &AttendanceService{repos: repos, tx: tx}
}

type AttendanceCommand struct {
	StudentID      string
	GroupID        string
	TeacherID      string
	AttendanceDate string
	Status         string
	Note           string
}

func (s *AttendanceService) Create(ctx context.Context, actor Actor, cmd AttendanceCommand) (*models.Attendance, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	m, err := s.validateAndBuild(ctx, s.repos, actor, cmd)
	if err != nil {
		return nil, err
	}
	if err := s.repos.Attendance.Create(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AttendanceService) CreateBulk(ctx context.Context, actor Actor, commands []AttendanceCommand) ([]models.Attendance, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	if len(commands) == 0 {
		return nil, invalid("attendance", "minimal satu data absensi harus dikirim")
	}
	var created []models.Attendance
	err := s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		batch := make([]models.Attendance, 0, len(commands))
		for i, cmd := range commands {
			m, err := s.validateAndBuild(ctx, repos, actor, cmd)
			if err != nil {
				return fmt.Errorf("attendance[%d]: %w", i, err)
			}
			batch = append(batch, *m)
		}
		if err := repos.Attendance.CreateBatch(ctx, batch); err != nil {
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

func (s *AttendanceService) Get(ctx context.Context, actor Actor, id uuid.UUID) (*models.Attendance, error) {
	m, err := s.repos.Attendance.FindByID(ctx, id)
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

func (s *AttendanceService) Update(ctx context.Context, actor Actor, id uuid.UUID, cmd AttendanceCommand) (*models.Attendance, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	old, err := s.repos.Attendance.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || old.TeacherID != *actor.TeacherID) {
		return nil, ErrForbidden
	}
	m, err := s.validateAndBuild(ctx, s.repos, actor, cmd)
	if err != nil {
		return nil, err
	}
	m.ID = old.ID
	m.CreatedAt = old.CreatedAt
	if err := s.repos.Attendance.Update(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *AttendanceService) Delete(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return err
	}
	old, err := s.repos.Attendance.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || old.TeacherID != *actor.TeacherID) {
		return ErrForbidden
	}
	return persistenceError(s.repos.Attendance.Delete(ctx, id))
}

func (s *AttendanceService) List(ctx context.Context, actor Actor, filter repository.AttendanceFilter) ([]models.Attendance, repository.PageMeta, error) {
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
	return s.repos.Attendance.List(ctx, filter)
}

func (s *AttendanceService) Summary(ctx context.Context, actor Actor, filter repository.AttendanceFilter) (repository.AttendanceSummary, error) {
	switch actor.Role {
	case models.RoleAdmin, models.RoleKepala:
	case models.RoleGuru:
		if actor.TeacherID == nil {
			return repository.AttendanceSummary{}, ErrForbidden
		}
		filter.TeacherID = actor.TeacherID
	default:
		return repository.AttendanceSummary{}, ErrUnauthorized
	}
	return s.repos.Attendance.Summary(ctx, filter)
}

func (s *AttendanceService) validateAndBuild(ctx context.Context, repos *repository.Repositories, actor Actor, cmd AttendanceCommand) (*models.Attendance, error) {
	studentID, err := uuid.Parse(cmd.StudentID)
	if err != nil {
		return nil, invalid("student_id", "UUID tidak valid")
	}
	groupID, err := uuid.Parse(cmd.GroupID)
	if err != nil {
		return nil, invalid("halaqoh_group_id", "UUID tidak valid")
	}
	date, err := time.Parse("2006-01-02", cmd.AttendanceDate)
	if err != nil {
		return nil, invalid("attendance_date", "format tanggal harus YYYY-MM-DD")
	}
	if !validAttendanceStatus(cmd.Status) {
		return nil, invalid("status", "status absensi tidak valid")
	}
	group, err := repos.Halaqoh.FindGroup(ctx, groupID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	semester, err := repos.Academic.FindSemester(ctx, group.SemesterID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if semester.AcademicYearID != group.AcademicYearID {
		return nil, invalid("semester_id", "semester tidak sesuai tahun pelajaran halaqoh")
	}
	if date.Before(semester.StartDate) || date.After(semester.EndDate) {
		return nil, invalid("attendance_date", "tanggal di luar rentang semester halaqoh")
	}
	student, err := repos.Students.FindByID(ctx, studentID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if !student.IsActive {
		return nil, invalid("student_id", "siswa tidak aktif")
	}
	var teacherID uuid.UUID
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil {
			return nil, ErrForbidden
		}
		teacherID = *actor.TeacherID
		if err := canWriteStudentInGroup(ctx, repos, actor, studentID, groupID, group.AcademicYearID, group.SemesterID); err != nil {
			return nil, err
		}
	} else {
		teacherID = group.TeacherID
		if cmd.TeacherID != "" {
			requestedID, parseErr := uuid.Parse(cmd.TeacherID)
			if parseErr != nil {
				return nil, invalid("teacher_id", "UUID guru tidak valid")
			}
			if requestedID != group.TeacherID {
				return nil, invalid("teacher_id", "guru harus sesuai pembimbing halaqoh")
			}
		}
	}
	return &models.Attendance{StudentID: studentID, HalaqohGroupID: groupID, TeacherID: teacherID, AcademicYearID: group.AcademicYearID, SemesterID: group.SemesterID, AttendanceDate: date, Status: cmd.Status, Note: cmd.Note}, nil
}

func validAttendanceStatus(status string) bool {
	switch status {
	case models.AttendancePresent, models.AttendanceSick, models.AttendancePermission, models.AttendanceAbsent:
		return true
	}
	return false
}
