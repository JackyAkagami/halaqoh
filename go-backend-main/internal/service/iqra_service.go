package service

import (
	"context"
	"errors"
	"time"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
)

type IqraService struct{ repos *repository.Repositories }

func NewIqraService(repos *repository.Repositories) *IqraService { return &IqraService{repos: repos} }

type IqraCommand struct {
	StudentID      string
	GroupID        string
	TeacherID      string
	Level          string
	StartDate      string
	CompletionDate *string
	LastPage       int
	Status         string
	Note           string
}

func (s *IqraService) Create(ctx context.Context, actor Actor, cmd IqraCommand) (*models.IqraProgress, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	m, err := s.build(ctx, actor, cmd)
	if err != nil {
		return nil, err
	}
	if err := s.repos.StudentRecords.CreateIqraProgress(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *IqraService) Update(ctx context.Context, actor Actor, id uuid.UUID, cmd IqraCommand) (*models.IqraProgress, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	old, err := s.repos.StudentRecords.FindIqraProgress(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || old.TeacherID != *actor.TeacherID) {
		return nil, ErrForbidden
	}
	m, err := s.build(ctx, actor, cmd)
	if err != nil {
		return nil, err
	}
	m.ID, m.CreatedAt = old.ID, old.CreatedAt
	if err := s.repos.StudentRecords.UpdateIqraProgress(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *IqraService) Get(ctx context.Context, actor Actor, id uuid.UUID) (*models.IqraProgress, error) {
	m, err := s.repos.StudentRecords.FindIqraProgress(ctx, id)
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

func (s *IqraService) Delete(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return err
	}
	m, err := s.repos.StudentRecords.FindIqraProgress(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || m.TeacherID != *actor.TeacherID) {
		return ErrForbidden
	}
	return persistenceError(s.repos.StudentRecords.DeleteIqraProgress(ctx, id))
}

func (s *IqraService) List(ctx context.Context, actor Actor, studentID, groupID, yearID, semesterID *uuid.UUID, search string, page repository.PageRequest) ([]models.IqraProgress, repository.PageMeta, error) {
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
	return s.repos.StudentRecords.ListIqraProgress(ctx, studentID, teacherID, groupID, yearID, semesterID, search, page)
}

func (s *IqraService) build(ctx context.Context, actor Actor, cmd IqraCommand) (*models.IqraProgress, error) {
	studentID, err := uuid.Parse(cmd.StudentID)
	if err != nil {
		return nil, invalid("student_id", "UUID tidak valid")
	}
	groupID, err := uuid.Parse(cmd.GroupID)
	if err != nil {
		return nil, invalid("halaqoh_group_id", "UUID tidak valid")
	}
	start, err := time.Parse("2006-01-02", cmd.StartDate)
	if err != nil {
		return nil, invalid("start_date", "format tanggal harus YYYY-MM-DD")
	}
	var completion *time.Time
	if cmd.CompletionDate != nil && *cmd.CompletionDate != "" {
		value, err := time.Parse("2006-01-02", *cmd.CompletionDate)
		if err != nil {
			return nil, invalid("completion_date", "format tanggal harus YYYY-MM-DD")
		}
		completion = &value
	}
	if cmd.LastPage < 0 {
		return nil, invalid("last_page", "halaman terakhir tidak boleh negatif")
	}
	if cmd.Status != models.ProgressInProgress && cmd.Status != models.ProgressCompleted {
		return nil, invalid("status", "status progres Iqra tidak valid")
	}
	if (cmd.Status == models.ProgressCompleted) != (completion != nil) {
		return nil, invalid("completion_date", "tanggal selesai wajib tepat saat status COMPLETED")
	}
	validLevels := map[string]bool{"IQRA_1": true, "IQRA_2": true, "IQRA_3": true, "IQRA_4": true, "IQRA_5": true, "IQRA_6": true, "AL_QURAN": true}
	if !validLevels[cmd.Level] {
		return nil, invalid("iqra_level", "jilid Iqra tidak valid")
	}
	group, err := s.repos.Halaqoh.FindGroup(ctx, groupID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	semester, err := s.repos.Academic.FindSemester(ctx, group.SemesterID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if start.Before(semester.StartDate) || start.After(semester.EndDate) || (completion != nil && (completion.Before(start) || completion.After(semester.EndDate))) {
		return nil, invalid("start_date", "tanggal progres berada di luar periode semester")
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
	var teacherID uuid.UUID
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil {
			return nil, ErrForbidden
		}
		teacherID = *actor.TeacherID
		if err := canWriteStudentInGroup(ctx, s.repos, actor, studentID, groupID, group.AcademicYearID, group.SemesterID); err != nil {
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
	return &models.IqraProgress{StudentID: studentID, TeacherID: teacherID, HalaqohGroupID: groupID, AcademicYearID: group.AcademicYearID, SemesterID: group.SemesterID, IqraLevel: cmd.Level, StartDate: start, CompletionDate: completion, LastPage: cmd.LastPage, Status: cmd.Status, Note: cmd.Note}, nil
}
