package service

import (
	"context"
	"errors"
	"math"
	"strings"

	"github.com/google/uuid"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
)

type ReportService struct{ repos *repository.Repositories }

func NewReportService(repos *repository.Repositories) *ReportService {
	return &ReportService{repos: repos}
}

func (s *ReportService) GenerateForSemester(ctx context.Context, actor Actor, studentID, semesterID uuid.UUID) (*StudentReport, error) {
	semester, err := s.repos.Academic.FindSemester(ctx, semesterID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	return s.GenerateStudentReport(ctx, actor, studentID, semester.AcademicYearID, semester.ID)
}

func (s *ReportService) GenerateCurrent(ctx context.Context, actor Actor, studentID uuid.UUID) (*StudentReport, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru, models.RoleKepala); err != nil {
		return nil, err
	}
	year, err := s.repos.Academic.ActiveYear(ctx)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	return s.GenerateForAcademicYear(ctx, actor, studentID, year.ID)
}

func (s *ReportService) GenerateForAcademicYear(ctx context.Context, actor Actor, studentID, yearID uuid.UUID) (*StudentReport, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru, models.RoleKepala); err != nil {
		return nil, err
	}
	year, err := s.repos.Academic.FindYear(ctx, yearID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	semesters, _, err := s.repos.Academic.ListSemesters(ctx, &yearID, "", repository.PageRequest{Page: 1, Limit: repository.MaxLimit, Sort: "start_date", Order: "ASC"})
	if err != nil {
		return nil, err
	}
	if len(semesters) == 0 {
		return nil, invalid("academic_year_id", "tahun pelajaran belum memiliki semester")
	}
	scale, err := s.repos.GradeScales.FindForAcademicYear(ctx, year.ID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, invalid("grade_scale", "grade scale belum dikonfigurasi")
	}
	if err != nil {
		return nil, err
	}
	reports := make([]*StudentReport, 0, len(semesters))
	for _, semester := range semesters {
		part, err := s.GenerateStudentReport(ctx, actor, studentID, year.ID, semester.ID)
		if errors.Is(err, ErrForbidden) && actor.Role == models.RoleGuru {
			continue
		}
		if err != nil {
			return nil, err
		}
		reports = append(reports, part)
	}
	if len(reports) == 0 {
		return nil, ErrForbidden
	}
	return combineAnnualReports(year.Name, reports, *scale)
}

func combineAnnualReports(yearName string, reports []*StudentReport, scale models.GradeScale) (*StudentReport, error) {
	result := *reports[0]
	result.Academic = ReportAcademic{AcademicYear: yearName, Semester: "Tahunan", KKM: reports[0].Academic.KKM}
	result.Tahsin = []ReportGrade{}
	result.Tahfidz = []ReportTahfidz{}
	result.Attitude = ReportAttitude{}
	result.Attendance = ReportAttendance{}
	result.Notes = ReportNotes{}
	tahsinIndex, tahfidzIndex := map[string]int{}, map[string]int{}
	tahsinTotal, tahsinCount := map[string]float64{}, map[string]int{}
	tahfidzTotal, tahfidzCount := map[string]float64{}, map[string]int{}
	var attitudeTotal [3]float64
	var attitudeCount [3]int
	var noteBuckets [3][]string
	statusRank := map[string]int{models.TahfidzNotStarted: 0, models.TahfidzInProgress: 1, models.TahfidzCompleted: 2}
	for _, report := range reports {
		for _, item := range report.Tahsin {
			idx, ok := tahsinIndex[item.Name]
			if !ok {
				idx = len(result.Tahsin)
				tahsinIndex[item.Name] = idx
				result.Tahsin = append(result.Tahsin, ReportGrade{No: idx + 1, Name: item.Name})
			}
			if item.Score != nil {
				tahsinTotal[item.Name] += *item.Score
				tahsinCount[item.Name]++
			}
		}
		for _, item := range report.Tahfidz {
			idx, ok := tahfidzIndex[item.Name]
			if !ok {
				idx = len(result.Tahfidz)
				tahfidzIndex[item.Name] = idx
				result.Tahfidz = append(result.Tahfidz, ReportTahfidz{No: idx + 1, Name: item.Name, Status: models.TahfidzNotStarted})
			}
			if item.Score != nil {
				tahfidzTotal[item.Name] += *item.Score
				tahfidzCount[item.Name]++
			}
			if statusRank[item.Status] > statusRank[result.Tahfidz[idx].Status] {
				result.Tahfidz[idx].Status = item.Status
			}
		}
		for i, val := range []*float64{report.Attitude.Attendance, report.Attitude.Discipline, report.Attitude.Assignment} {
			if val != nil {
				attitudeTotal[i] += *val
				attitudeCount[i]++
			}
		}
		result.Attendance.Present += report.Attendance.Present
		result.Attendance.Sick += report.Attendance.Sick
		result.Attendance.Permission += report.Attendance.Permission
		result.Attendance.Absent += report.Attendance.Absent
		for i, note := range []string{report.Notes.Tahsin, report.Notes.Tahfidz, report.Notes.Advisor} {
			if note != "" {
				noteBuckets[i] = append(noteBuckets[i], report.Academic.Semester+": "+note)
			}
		}
	}
	engine := NewGradeScaleEngine(scale)
	for i := range result.Tahsin {
		item := &result.Tahsin[i]
		if n := tahsinCount[item.Name]; n > 0 {
			score := math.Round(tahsinTotal[item.Name]/float64(n)*100) / 100
			item.Score = &score
			grade, err := engine.EvaluateScore(score)
			if err != nil {
				return nil, err
			}
			item.Letter, item.Description, item.MeetsKKM = grade.Letter, grade.Description, &grade.MeetsPassingScore
		}
	}
	for i := range result.Tahfidz {
		item := &result.Tahfidz[i]
		if n := tahfidzCount[item.Name]; n > 0 {
			score := math.Round(tahfidzTotal[item.Name]/float64(n)*100) / 100
			item.Score = &score
			grade, err := engine.EvaluateScore(score)
			if err != nil {
				return nil, err
			}
			item.Letter, item.Description, item.MeetsKKM = grade.Letter, grade.Description, &grade.MeetsPassingScore
		}
	}
	result.Attitude.Attendance = averageOptional(attitudeTotal[0], attitudeCount[0])
	result.Attitude.Discipline = averageOptional(attitudeTotal[1], attitudeCount[1])
	result.Attitude.Assignment = averageOptional(attitudeTotal[2], attitudeCount[2])
	totalAttendance := result.Attendance.Present + result.Attendance.Sick + result.Attendance.Permission + result.Attendance.Absent
	if totalAttendance > 0 {
		result.Attendance.Percentage = math.Round(float64(result.Attendance.Present)*10000/float64(totalAttendance)) / 100
	}
	result.Notes = ReportNotes{Tahsin: strings.Join(noteBuckets[0], "\n"), Tahfidz: strings.Join(noteBuckets[1], "\n"), Advisor: strings.Join(noteBuckets[2], "\n")}
	return &result, nil
}

func averageOptional(total float64, count int) *float64 {
	if count == 0 {
		return nil
	}
	avg := math.Round(total/float64(count)*100) / 100
	return &avg
}

type StudentReport struct {
	Student    ReportStudent    `json:"student"`
	Academic   ReportAcademic   `json:"academic"`
	Tahsin     []ReportGrade    `json:"tahsin"`
	Tahfidz    []ReportTahfidz  `json:"tahfidz"`
	Attitude   ReportAttitude   `json:"attitude"`
	Attendance ReportAttendance `json:"attendance"`
	Notes      ReportNotes      `json:"notes"`
}

type ReportStudent struct {
	ID    uuid.UUID `json:"id"`
	Name  string    `json:"name"`
	NIS   string    `json:"nis"`
	NISN  string    `json:"nisn,omitempty"`
	Class string    `json:"class"`
}

type ReportAcademic struct {
	AcademicYear string  `json:"academic_year"`
	Semester     string  `json:"semester"`
	KKM          float64 `json:"kkm"`
}

type ReportGrade struct {
	No          int      `json:"no"`
	Name        string   `json:"name"`
	Score       *float64 `json:"score"`
	Letter      string   `json:"letter"`
	Description string   `json:"description"`
	MeetsKKM    *bool    `json:"meets_kkm,omitempty"`
}

type ReportTahfidz struct {
	No          int      `json:"no"`
	Name        string   `json:"name"`
	Score       *float64 `json:"score"`
	Letter      string   `json:"letter"`
	Description string   `json:"description"`
	Status      string   `json:"status"`
	MeetsKKM    *bool    `json:"meets_kkm,omitempty"`
}

type ReportAttitude struct {
	Attendance *float64 `json:"attendance"`
	Discipline *float64 `json:"discipline"`
	Assignment *float64 `json:"assignment"`
}

type ReportAttendance struct {
	Present    int64   `json:"present"`
	Sick       int64   `json:"sick"`
	Permission int64   `json:"permission"`
	Absent     int64   `json:"absent_without_reason"`
	Percentage float64 `json:"attendance_percentage"`
}

type ReportNotes struct {
	Tahsin  string `json:"tahsin"`
	Tahfidz string `json:"tahfidz"`
	Advisor string `json:"advisor"`
}

func (s *ReportService) GenerateStudentReport(ctx context.Context, actor Actor, studentID, academicYearID, semesterID uuid.UUID) (*StudentReport, error) {
	if err := requireRole(actor, models.RoleAdmin, models.RoleGuru, models.RoleKepala); err != nil {
		return nil, err
	}
	year, err := s.repos.Academic.FindYear(ctx, academicYearID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	semester, err := s.repos.Academic.FindSemester(ctx, semesterID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	if semester.AcademicYearID != year.ID {
		return nil, invalid("semester_id", "semester tidak berada pada tahun pelajaran yang dipilih")
	}
	if actor.Role == models.RoleGuru {
		if actor.TeacherID == nil {
			return nil, ErrForbidden
		}
		allowed, err := s.repos.Access.TeacherCanAccessStudent(ctx, *actor.TeacherID, studentID, year.ID, semester.ID)
		if err != nil {
			return nil, err
		}
		if !allowed {
			return nil, ErrForbidden
		}
	}
	identity, err := s.repos.Reports.FindStudentIdentity(ctx, studentID, year.ID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	scale, err := s.repos.GradeScales.FindForAcademicYear(ctx, year.ID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, invalid("grade_scale", "grade scale belum dikonfigurasi")
	}
	if err != nil {
		return nil, err
	}
	engine := NewGradeScaleEngine(*scale)

	className := ""
	if identity.Class != nil {
		className = identity.Class.Name
	}
	report := &StudentReport{
		Student:  ReportStudent{ID: identity.Student.ID, Name: identity.Student.FullName, NIS: identity.Student.NIS, NISN: identity.Student.NISN, Class: className},
		Academic: ReportAcademic{AcademicYear: year.Name, Semester: semester.Name, KKM: scale.PassingScore},
		Tahsin:   []ReportGrade{}, Tahfidz: []ReportTahfidz{},
	}
	tahsinRows, err := s.repos.Reports.ListTahsin(ctx, studentID, year.ID, semester.ID)
	if err != nil {
		return nil, err
	}
	for i, row := range tahsinRows {
		item := ReportGrade{No: i + 1, Name: row.Name, Score: row.Score}
		if row.Score != nil {
			grade, err := engine.EvaluateScore(*row.Score)
			if err != nil {
				return nil, err
			}
			item.Letter, item.Description = grade.Letter, grade.Description
			item.MeetsKKM = &grade.MeetsPassingScore
		}
		report.Tahsin = append(report.Tahsin, item)
	}
	tahfidzRows, err := s.repos.Reports.ListTahfidz(ctx, studentID, year.ID, semester.ID)
	if err != nil {
		return nil, err
	}
	for i, row := range tahfidzRows {
		status := models.TahfidzNotStarted
		if row.Status != nil {
			status = *row.Status
		}
		item := ReportTahfidz{No: i + 1, Name: row.Name, Score: row.Score, Status: status}
		if row.Score != nil {
			grade, err := engine.EvaluateScore(*row.Score)
			if err != nil {
				return nil, err
			}
			item.Letter, item.Description = grade.Letter, grade.Description
			item.MeetsKKM = &grade.MeetsPassingScore
		}
		report.Tahfidz = append(report.Tahfidz, item)
	}
	attitude, err := s.repos.Reports.FindAttitude(ctx, studentID, year.ID, semester.ID)
	if err == nil {
		report.Attitude = ReportAttitude{Attendance: attitude.AttendanceValue, Discipline: attitude.DisciplineValue, Assignment: attitude.AssignmentValue}
	} else if !errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, err
	}
	attendance, err := s.repos.Reports.AttendanceSummary(ctx, studentID, year.ID, semester.ID)
	if err != nil {
		return nil, err
	}
	report.Attendance = ReportAttendance{Present: attendance.Present, Sick: attendance.Sick, Permission: attendance.Permission, Absent: attendance.Absent, Percentage: math.Round(attendance.Percentage*100) / 100}
	notes, err := s.repos.Reports.ListNotes(ctx, studentID, year.ID, semester.ID)
	if err != nil {
		return nil, err
	}
	for _, note := range notes {
		switch note.NoteType {
		case "TAHSIN":
			report.Notes.Tahsin = note.Content
		case "TAHFIDZ":
			report.Notes.Tahfidz = note.Content
		case "PEMBIMBING":
			report.Notes.Advisor = note.Content
		}
	}
	return report, nil
}
