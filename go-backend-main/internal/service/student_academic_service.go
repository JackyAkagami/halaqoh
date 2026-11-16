package service

import (
	"context"
	"errors"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
)

type StudentAcademicService struct{ repos *repository.Repositories }

func NewStudentAcademicService(repos *repository.Repositories) *StudentAcademicService {
	return &StudentAcademicService{repos: repos}
}

type AttitudeCommand struct {
	StudentID, TeacherID, AcademicYearID, SemesterID  string
	AttendanceValue, DisciplineValue, AssignmentValue *float64
	Note                                              string
}
type TeacherNoteCommand struct {
	StudentID, TeacherID, AcademicYearID, SemesterID, NoteType, Content string
}

func (s *StudentAcademicService) SaveAttitude(ctx context.Context, actor Actor, cmd AttitudeCommand) (*models.AttitudeAssessment, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	studentID, err := uuid.Parse(cmd.StudentID)
	if err != nil {
		return nil, invalid("student_id", "UUID tidak valid")
	}
	semesterID, err := uuid.Parse(cmd.SemesterID)
	if err != nil {
		return nil, invalid("semester_id", "UUID tidak valid")
	}
	semester, err := s.repos.Academic.FindSemester(ctx, semesterID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if cmd.AcademicYearID != "" {
		yearID, parseErr := uuid.Parse(cmd.AcademicYearID)
		if parseErr != nil || yearID != semester.AcademicYearID {
			return nil, invalid("academic_year_id", "tahun pelajaran tidak sesuai semester")
		}
	}
	if err := validateOptionalScores(map[string]*float64{"attendance_value": cmd.AttendanceValue, "discipline_value": cmd.DisciplineValue, "assignment_value": cmd.AssignmentValue}); err != nil {
		return nil, err
	}
	teacherID, err := s.resolveTeacher(ctx, actor, cmd.TeacherID, studentID, semester.AcademicYearID, semesterID)
	if err != nil {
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
	result := &models.AttitudeAssessment{StudentID: studentID, TeacherID: teacherID, AcademicYearID: semester.AcademicYearID, SemesterID: semesterID, AttendanceValue: cmd.AttendanceValue, DisciplineValue: cmd.DisciplineValue, AssignmentValue: cmd.AssignmentValue, Note: cmd.Note}
	if existing, err := s.repos.StudentRecords.FindAttitude(ctx, studentID, semesterID); err == nil {
		result.ID, result.CreatedAt = existing.ID, existing.CreatedAt
	} else if !errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, err
	}
	if err := s.repos.StudentRecords.SaveAttitude(ctx, result); err != nil {
		return nil, persistenceError(err)
	}
	return result, nil
}

func (s *StudentAcademicService) ListAttitudes(ctx context.Context, actor Actor, studentID, yearID, semesterID *uuid.UUID, search string, page repository.PageRequest) ([]models.AttitudeAssessment, repository.PageMeta, error) {
	var teacherID *uuid.UUID
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil {
			return nil, repository.PageMeta{}, ErrForbidden
		}
		teacherID = actor.TeacherID
	} else if err := requireRole(actor, models.RoleAdmin, models.RoleKepala); err != nil {
		return nil, repository.PageMeta{}, err
	}
	return s.repos.StudentRecords.ListAttitudes(ctx, studentID, teacherID, yearID, semesterID, search, page)
}

func (s *StudentAcademicService) UpdateAttitude(ctx context.Context, actor Actor, id uuid.UUID, cmd AttitudeCommand) (*models.AttitudeAssessment, error) {
	old, err := s.repos.StudentRecords.FindAttitudeByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || old.TeacherID != *actor.TeacherID) {
		return nil, ErrForbidden
	}
	studentID, err := uuid.Parse(cmd.StudentID)
	if err != nil || studentID != old.StudentID {
		return nil, invalid("student_id", "siswa tidak dapat diubah pada update")
	}
	semesterID, err := uuid.Parse(cmd.SemesterID)
	if err != nil || semesterID != old.SemesterID {
		return nil, invalid("semester_id", "semester tidak dapat diubah pada update")
	}
	result, err := s.SaveAttitude(ctx, actor, cmd)
	if err != nil {
		return nil, err
	}
	result.ID, result.CreatedAt = old.ID, old.CreatedAt
	if err := s.repos.StudentRecords.SaveAttitude(ctx, result); err != nil {
		return nil, persistenceError(err)
	}
	return result, nil
}

func (s *StudentAcademicService) DeleteAttitude(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return err
	}
	m, err := s.repos.StudentRecords.FindAttitudeByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || m.TeacherID != *actor.TeacherID) {
		return ErrForbidden
	}
	return persistenceError(s.repos.StudentRecords.DeleteAttitude(ctx, m.ID))
}

func (s *StudentAcademicService) CreateTeacherNote(ctx context.Context, actor Actor, cmd TeacherNoteCommand) (*models.TeacherNote, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	studentID, err := uuid.Parse(cmd.StudentID)
	if err != nil {
		return nil, invalid("student_id", "UUID tidak valid")
	}
	semesterID, err := uuid.Parse(cmd.SemesterID)
	if err != nil {
		return nil, invalid("semester_id", "UUID tidak valid")
	}
	semester, err := s.repos.Academic.FindSemester(ctx, semesterID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if cmd.AcademicYearID != "" {
		yearID, parseErr := uuid.Parse(cmd.AcademicYearID)
		if parseErr != nil || yearID != semester.AcademicYearID {
			return nil, invalid("academic_year_id", "tahun pelajaran tidak sesuai semester")
		}
	}
	switch cmd.NoteType {
	case "TAHSIN", "TAHFIDZ", "PEMBIMBING":
	default:
		return nil, invalid("note_type", "jenis catatan tidak valid")
	}
	if cmd.Content == "" {
		return nil, invalid("content", "isi catatan wajib diisi")
	}
	teacherID, err := s.resolveTeacher(ctx, actor, cmd.TeacherID, studentID, semester.AcademicYearID, semesterID)
	if err != nil {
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
	m := &models.TeacherNote{StudentID: studentID, TeacherID: teacherID, AcademicYearID: semester.AcademicYearID, SemesterID: semesterID, NoteType: cmd.NoteType, Content: cmd.Content}
	if err := s.repos.StudentRecords.CreateTeacherNote(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *StudentAcademicService) UpdateTeacherNote(ctx context.Context, actor Actor, id uuid.UUID, content string) (*models.TeacherNote, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return nil, err
	}
	m, err := s.repos.StudentRecords.FindTeacherNote(ctx, id)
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
	}
	if content == "" {
		return nil, invalid("content", "isi catatan wajib diisi")
	}
	m.Content = content
	if err := s.repos.StudentRecords.UpdateTeacherNote(ctx, m); err != nil {
		return nil, persistenceError(err)
	}
	return m, nil
}

func (s *StudentAcademicService) ListTeacherNotes(ctx context.Context, actor Actor, studentID, yearID, semesterID *uuid.UUID, search string, page repository.PageRequest) ([]models.TeacherNote, repository.PageMeta, error) {
	var teacherID *uuid.UUID
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil {
			return nil, repository.PageMeta{}, ErrForbidden
		}
		teacherID = actor.TeacherID
	} else if err := requireRole(actor, models.RoleAdmin, models.RoleKepala); err != nil {
		return nil, repository.PageMeta{}, err
	}
	return s.repos.StudentRecords.ListTeacherNotes(ctx, studentID, teacherID, yearID, semesterID, search, page)
}

func (s *StudentAcademicService) DeleteTeacherNote(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru); err != nil {
		return err
	}
	m, err := s.repos.StudentRecords.FindTeacherNote(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return ErrNotFound
	}
	if err != nil {
		return err
	}
	if actor.Role == models.RoleGuru && (actor.TeacherID == nil || m.TeacherID != *actor.TeacherID) {
		return ErrForbidden
	}
	return persistenceError(s.repos.StudentRecords.DeleteTeacherNote(ctx, m.ID))
}

func (s *StudentAcademicService) resolveTeacher(ctx context.Context, actor Actor, requested string, studentID, yearID, semesterID uuid.UUID) (uuid.UUID, error) {
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil {
			return uuid.Nil, ErrForbidden
		}
		ok, err := s.repos.Access.TeacherCanAccessStudent(ctx, *actor.TeacherID, studentID, yearID, semesterID)
		if err != nil {
			return uuid.Nil, err
		}
		if !ok {
			return uuid.Nil, ErrForbidden
		}
		return *actor.TeacherID, nil
	}
	if requested == "" {
		return uuid.Nil, invalid("teacher_id", "teacher_id wajib diisi")
	}
	id, err := uuid.Parse(requested)
	if err != nil {
		return uuid.Nil, invalid("teacher_id", "UUID tidak valid")
	}
	if _, err := s.repos.Teachers.FindByID(ctx, id); errors.Is(err, gorm.ErrRecordNotFound) {
		return uuid.Nil, invalid("teacher_id", "guru tidak ditemukan")
	} else if err != nil {
		return uuid.Nil, err
	}
	return id, nil
}

func validateOptionalScores(values map[string]*float64) error {
	for field, value := range values {
		if value != nil && (*value < 0 || *value > 100) {
			return invalid(field, "nilai harus berada pada rentang 0 sampai 100")
		}
	}
	return nil
}
