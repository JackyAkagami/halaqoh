package repository

import (
	"context"
	"math"
	"strings"
	"time"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
)

type AttendanceFilter struct {
	StudentID  *uuid.UUID
	TeacherID  *uuid.UUID
	GroupID    *uuid.UUID
	ClassID    *uuid.UUID
	SemesterID *uuid.UUID
	StartDate  *time.Time
	EndDate    *time.Time
	Status     string
	Search     string
	Page       PageRequest
}

type AttendanceSummary struct {
	Present    int64   `json:"present"`
	Sick       int64   `json:"sick"`
	Permission int64   `json:"permission"`
	Absent     int64   `json:"absent_without_reason"`
	Total      int64   `json:"total"`
	Percentage float64 `json:"attendance_percentage"`
}

type AttendanceRepository struct{ db *gorm.DB }

func NewAttendanceRepository(db *gorm.DB) *AttendanceRepository { return &AttendanceRepository{db: db} }
func (r *AttendanceRepository) Create(ctx context.Context, m *models.Attendance) error {
	return r.db.WithContext(ctx).Create(m).Error
}
func (r *AttendanceRepository) CreateBatch(ctx context.Context, rows []models.Attendance) error {
	if len(rows) == 0 {
		return nil
	}
	return r.db.WithContext(ctx).CreateInBatches(&rows, 200).Error
}
func (r *AttendanceRepository) FindByID(ctx context.Context, id uuid.UUID) (*models.Attendance, error) {
	var m models.Attendance
	err := r.db.WithContext(ctx).First(&m, "id = ?", id).Error
	return &m, err
}
func (r *AttendanceRepository) Update(ctx context.Context, m *models.Attendance) error {
	return r.db.WithContext(ctx).Save(m).Error
}
func (r *AttendanceRepository) Delete(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.Attendance{}, "id = ?", id).Error
}

func (r *AttendanceRepository) List(ctx context.Context, f AttendanceFilter) ([]models.Attendance, PageMeta, error) {
	page := f.Page.Normalize()
	if page.Sort == "" {
		page.Sort, page.Order = "attendance_date", "DESC"
	}
	query := r.db.WithContext(ctx).Model(&models.Attendance{})
	if f.StudentID != nil {
		query = query.Where("attendance.student_id = ?", *f.StudentID)
	}
	if f.TeacherID != nil {
		query = query.Where("attendance.teacher_id = ?", *f.TeacherID)
	}
	if f.GroupID != nil {
		query = query.Where("attendance.halaqoh_group_id = ?", *f.GroupID)
	}
	if f.SemesterID != nil {
		query = query.Where("attendance.semester_id = ?", *f.SemesterID)
	}
	if f.StartDate != nil {
		query = query.Where("attendance.attendance_date >= ?", *f.StartDate)
	}
	if f.EndDate != nil {
		query = query.Where("attendance.attendance_date <= ?", *f.EndDate)
	}
	if f.Status != "" {
		query = query.Where("attendance.status = ?", f.Status)
	}
	if term := strings.TrimSpace(f.Search); term != "" {
		query = query.Joins("JOIN students st ON st.id = attendance.student_id").Where("(st.full_name ILIKE ? OR st.nis ILIKE ?)", "%"+term+"%", "%"+term+"%")
	}
	if f.ClassID != nil {
		query = query.Joins("JOIN student_class_enrollments sce ON sce.student_id = attendance.student_id AND sce.academic_year_id = attendance.academic_year_id AND sce.class_id = ?", *f.ClassID)
	}
	var total int64
	if err := query.Distinct("attendance.id").Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var rows []models.Attendance
	err := applyOrdering(query.Distinct("attendance.*"), page, map[string]string{"attendance_date": "attendance.attendance_date", "created_at": "attendance.created_at", "status": "attendance.status"}).Order("attendance.created_at DESC").Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&rows).Error
	return rows, NewPageMeta(page, total), err
}

func (r *AttendanceRepository) Summary(ctx context.Context, f AttendanceFilter) (AttendanceSummary, error) {
	query := r.db.WithContext(ctx).Model(&models.Attendance{})
	if f.StudentID != nil {
		query = query.Where("attendance.student_id = ?", *f.StudentID)
	}
	if f.TeacherID != nil {
		query = query.Where("attendance.teacher_id = ?", *f.TeacherID)
	}
	if f.GroupID != nil {
		query = query.Where("attendance.halaqoh_group_id = ?", *f.GroupID)
	}
	if f.SemesterID != nil {
		query = query.Where("attendance.semester_id = ?", *f.SemesterID)
	}
	if f.StartDate != nil {
		query = query.Where("attendance.attendance_date >= ?", *f.StartDate)
	}
	if f.EndDate != nil {
		query = query.Where("attendance.attendance_date <= ?", *f.EndDate)
	}
	if term := strings.TrimSpace(f.Search); term != "" {
		query = query.Joins("JOIN students st ON st.id = attendance.student_id").Where("(st.full_name ILIKE ? OR st.nis ILIKE ?)", "%"+term+"%", "%"+term+"%")
	}
	if f.ClassID != nil {
		query = query.Joins("JOIN student_class_enrollments sce ON sce.student_id = attendance.student_id AND sce.academic_year_id = attendance.academic_year_id AND sce.class_id = ?", *f.ClassID)
	}
	type countRow struct {
		Status string
		Count  int64
	}
	var counts []countRow
	if err := query.Select("attendance.status, COUNT(DISTINCT attendance.id) AS count").Group("attendance.status").Scan(&counts).Error; err != nil {
		return AttendanceSummary{}, err
	}
	var out AttendanceSummary
	for _, row := range counts {
		out.Total += row.Count
		switch row.Status {
		case models.AttendancePresent:
			out.Present = row.Count
		case models.AttendanceSick:
			out.Sick = row.Count
		case models.AttendancePermission:
			out.Permission = row.Count
		case models.AttendanceAbsent:
			out.Absent = row.Count
		}
	}
	if out.Total > 0 {
		out.Percentage = math.Round(float64(out.Present)*10000/float64(out.Total)) / 100
	}
	return out, nil
}
