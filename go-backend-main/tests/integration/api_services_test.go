package integration_test

import (
	"context"
	"errors"
	"fmt"
	"strings"
	"testing"
	"time"

	"github.com/google/uuid"
	"golang.org/x/crypto/bcrypt"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
	"halaqoh-api/internal/seed"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/jwt"
)

func TestSeedIsIdempotentAndAuthentication(t *testing.T) {
	db := openTestDatabase(t)
	ctx := context.Background()
	if err := seed.Run(ctx, db.db); err != nil {
		t.Fatalf("rerun seed: %v", err)
	}
	for model, want := range map[string]int64{"users": 4, "teachers": 2, "semesters": 2, "assessment_categories": 4, "tahfidz_materials": 12, "grade_scales": 1, "grade_scale_bands": 4} {
		var got int64
		if err := db.db.Table(model).Count(&got).Error; err != nil {
			t.Fatal(err)
		}
		if got != want {
			t.Errorf("%s count = %d, want %d", model, got, want)
		}
	}
	user, err := db.repos.Users.FindByUsername(ctx, "admin")
	if err != nil {
		t.Fatal(err)
	}
	if err := bcrypt.CompareHashAndPassword([]byte(user.PasswordHash), []byte("integration-admin-secret")); err != nil {
		t.Fatal("seed password is not a valid bcrypt hash")
	}
	manager, err := jwt.NewManager(strings.Repeat("s", 32), "integration-test", time.Minute)
	if err != nil {
		t.Fatal(err)
	}
	auth, err := service.NewAuthService(db.repos, db.tx, manager, 24*time.Hour)
	if err != nil {
		t.Fatal(err)
	}
	login, err := auth.Login(ctx, "admin", "integration-admin-secret")
	if err != nil {
		t.Fatalf("login: %v", err)
	}
	if login.AccessToken == "" || login.RefreshToken == "" {
		t.Fatal("login did not return both tokens")
	}
	if _, err := auth.Login(ctx, "admin", "incorrect-password"); !errors.Is(err, service.ErrUnauthorized) {
		t.Errorf("wrong-password error = %v, want unauthorized", err)
	}
	if _, err := manager.ParseAccess("not.a.jwt"); !errors.Is(err, jwt.ErrInvalidToken) {
		t.Errorf("invalid-token error = %v", err)
	}
	rotated, err := auth.Refresh(ctx, login.RefreshToken)
	if err != nil {
		t.Fatalf("refresh: %v", err)
	}
	if _, err := auth.Refresh(ctx, login.RefreshToken); !errors.Is(err, service.ErrUnauthorized) {
		t.Errorf("reused refresh-token error = %v, want unauthorized", err)
	}
	principal, err := auth.ResolvePrincipal(ctx, login.User.ID)
	if err != nil {
		t.Fatal(err)
	}
	if err := auth.Logout(ctx, principal, rotated.RefreshToken); err != nil {
		t.Fatalf("logout: %v", err)
	}
}

func TestStudentCRUDAndDuplicateNIS(t *testing.T) {
	db := openTestDatabase(t)
	ctx := context.Background()
	actor := jwt.Principal{Role: models.RoleAdmin}
	students := service.NewStudentService(db.repos)
	created, err := students.Create(ctx, actor, service.StudentCommand{NIS: "TEST-001", NISN: "TESTN-001", FullName: "Siswa Satu"})
	if err != nil {
		t.Fatal(err)
	}
	if _, err := students.Create(ctx, actor, service.StudentCommand{NIS: "TEST-001", FullName: "Duplikat"}); !errors.Is(err, service.ErrConflict) {
		t.Errorf("duplicate NIS error = %v, want conflict", err)
	}
	updated, err := students.Update(ctx, actor, created.ID, service.StudentCommand{NIS: "TEST-001", NISN: "TESTN-001", FullName: "Nama Diperbarui"})
	if err != nil {
		t.Fatal(err)
	}
	if updated.FullName != "Nama Diperbarui" {
		t.Errorf("updated name = %q", updated.FullName)
	}
	if err := students.Deactivate(ctx, actor, created.ID); err != nil {
		t.Fatal(err)
	}
	stored, err := db.repos.Students.FindByID(ctx, created.ID)
	if err != nil {
		t.Fatal(err)
	}
	if stored.IsActive {
		t.Error("deactivated student is still active")
	}
	if _, err := students.Get(ctx, actor, uuid.New()); !errors.Is(err, service.ErrNotFound) {
		t.Errorf("unknown student error = %v", err)
	}
}

func TestAttendanceAssessmentTahfidzReportAndAuthorization(t *testing.T) {
	db := openTestDatabase(t)
	ctx := context.Background()
	admin := jwt.Principal{Role: models.RoleAdmin}
	fixture := createFixture(t, db, "FLOW-001")
	attendanceService := service.NewAttendanceService(db.repos, db.tx)
	baseDate := fixture.semester.StartDate
	attendanceCommands := []service.AttendanceCommand{
		{StudentID: fixture.student.ID.String(), GroupID: fixture.group.ID.String(), AttendanceDate: baseDate.Format("2006-01-02"), Status: models.AttendancePresent},
		{StudentID: fixture.student.ID.String(), GroupID: fixture.group.ID.String(), AttendanceDate: baseDate.AddDate(0, 0, 1).Format("2006-01-02"), Status: models.AttendanceSick},
		{StudentID: fixture.student.ID.String(), GroupID: fixture.group.ID.String(), AttendanceDate: baseDate.AddDate(0, 0, 2).Format("2006-01-02"), Status: models.AttendancePermission},
	}
	if _, err := attendanceService.CreateBulk(ctx, admin, attendanceCommands); err != nil {
		t.Fatalf("bulk attendance: %v", err)
	}
	if _, err := attendanceService.Create(ctx, admin, attendanceCommands[0]); !errors.Is(err, service.ErrConflict) {
		t.Errorf("duplicate attendance error = %v, want conflict", err)
	}
	before := countRows(t, db.db, "attendance")
	rollbackBatch := []service.AttendanceCommand{attendanceCommands[0], attendanceCommands[0]}
	if _, err := attendanceService.CreateBulk(ctx, admin, rollbackBatch); !errors.Is(err, service.ErrConflict) {
		t.Errorf("duplicate bulk error = %v, want conflict", err)
	}
	if got := countRows(t, db.db, "attendance"); got != before {
		t.Errorf("bulk attendance left %d rows, want %d after rollback", got, before)
	}
	studentID, semesterID := fixture.student.ID, fixture.semester.ID
	summary, err := attendanceService.Summary(ctx, admin, repository.AttendanceFilter{StudentID: &studentID, SemesterID: &semesterID})
	if err != nil {
		t.Fatal(err)
	}
	if summary.Present != 1 || summary.Sick != 1 || summary.Permission != 1 || summary.Percentage < 33.33 || summary.Percentage > 33.34 {
		t.Errorf("attendance summary = %+v", summary)
	}

	assessments := service.NewAssessmentService(db.repos, db.tx)
	dates := baseDate.Format("2006-01-02")
	categories, _, err := db.repos.Assessments.ListCategories(ctx, models.AssessmentTahsin, true, "", repository.PageRequest{Page: 1, Limit: 100, Sort: "sequence"})
	if err != nil || len(categories) < 4 {
		t.Fatalf("load Tahsin categories: rows=%d err=%v", len(categories), err)
	}
	assessment := func(category models.AssessmentCategory, score float64) service.AssessmentCommand {
		return service.AssessmentCommand{StudentID: fixture.student.ID.String(), GroupID: fixture.group.ID.String(), CategoryID: category.ID.String(), Score: score, AssessedAt: dates}
	}
	for _, tt := range []struct {
		category models.AssessmentCategory
		score    float64
	}{{categories[0], 0}, {categories[1], 100}} {
		if _, err := assessments.Create(ctx, admin, assessment(tt.category, tt.score)); err != nil {
			t.Fatalf("valid assessment score %v: %v", tt.score, err)
		}
	}
	if _, err := assessments.CreateBulk(ctx, admin, []service.AssessmentCommand{assessment(categories[2], 82), assessment(categories[3], 83)}); err != nil {
		t.Fatalf("bulk assessments: %v", err)
	}
	for _, score := range []float64{-1, 101} {
		if _, err := assessments.Create(ctx, admin, assessment(categories[2], score)); !errors.Is(err, service.ErrValidation) {
			t.Errorf("score %v error = %v, want validation", score, err)
		}
	}
	if _, err := assessments.Create(ctx, admin, assessment(categories[0], 90)); !errors.Is(err, service.ErrConflict) {
		t.Errorf("duplicate assessment error = %v, want conflict", err)
	}
	assessmentCount := countRows(t, db.db, "student_assessments")
	if _, err := assessments.CreateBulk(ctx, admin, []service.AssessmentCommand{assessment(categories[2], 70), assessment(categories[2], 80)}); !errors.Is(err, service.ErrConflict) {
		t.Errorf("duplicate bulk assessment error = %v, want conflict", err)
	}
	if got := countRows(t, db.db, "student_assessments"); got != assessmentCount {
		t.Errorf("bulk assessment left %d rows, want %d after rollback", got, assessmentCount)
	}
	semesters, _, err := db.repos.Academic.ListSemesters(ctx, &fixture.year.ID, "", repository.PageRequest{Page: 1, Limit: 100, Sort: "start_date", Order: "ASC"})
	if err != nil || len(semesters) < 2 {
		t.Fatalf("load second semester: %v", err)
	}
	secondGroup, err := service.NewHalaqohService(db.repos, db.tx).Create(ctx, admin, service.HalaqohCommand{Name: "Second semester group", TeacherID: fixture.teacher.ID, AcademicYearID: fixture.year.ID, SemesterID: semesters[1].ID, StudentIDs: []uuid.UUID{fixture.student.ID}})
	if err != nil {
		t.Fatal(err)
	}
	secondDate := semesters[1].StartDate.Format("2006-01-02")
	if _, err := assessments.Create(ctx, admin, service.AssessmentCommand{StudentID: fixture.student.ID.String(), GroupID: secondGroup.ID.String(), CategoryID: categories[0].ID.String(), Score: 90, AssessedAt: secondDate}); err != nil {
		t.Fatalf("assessment in later semester: %v", err)
	}

	materials, _, err := db.repos.Assessments.ListTahfidzMaterials(ctx, true, "", repository.PageRequest{Page: 1, Limit: 100, Sort: "sequence"})
	if err != nil || len(materials) < 12 {
		t.Fatalf("load Tahfidz materials: rows=%d err=%v", len(materials), err)
	}
	tahfidz := service.NewTahfidzService(db.repos, db.tx)
	score := func(v float64) *float64 { return &v }
	tahfidzCmd := func(material models.TahfidzMaterial, value float64, status string) service.TahfidzCommand {
		return service.TahfidzCommand{StudentID: fixture.student.ID.String(), GroupID: fixture.group.ID.String(), MaterialID: material.ID.String(), Score: score(value), Status: status, AssessedAt: dates}
	}
	if _, err := tahfidz.Create(ctx, admin, tahfidzCmd(materials[0], 0, models.TahfidzInProgress)); err != nil {
		t.Fatalf("Tahfidz score zero: %v", err)
	}
	if _, err := tahfidz.Create(ctx, admin, tahfidzCmd(materials[1], 100, models.TahfidzCompleted)); err != nil {
		t.Fatalf("Tahfidz score 100: %v", err)
	}
	if _, err := tahfidz.CreateBulk(ctx, admin, []service.TahfidzCommand{tahfidzCmd(materials[2], 75, models.TahfidzInProgress), tahfidzCmd(materials[3], 92, models.TahfidzCompleted)}); err != nil {
		t.Fatalf("bulk Tahfidz assessments: %v", err)
	}
	for _, value := range []float64{-1, 101} {
		if _, err := tahfidz.Create(ctx, admin, tahfidzCmd(materials[2], value, models.TahfidzCompleted)); !errors.Is(err, service.ErrValidation) {
			t.Errorf("Tahfidz score %v error = %v, want validation", value, err)
		}
	}
	if _, err := tahfidz.Create(ctx, admin, tahfidzCmd(materials[0], 90, models.TahfidzCompleted)); !errors.Is(err, service.ErrConflict) {
		t.Errorf("duplicate Tahfidz error = %v, want conflict", err)
	}
	tahfidzCount := countRows(t, db.db, "tahfidz_assessments")
	if _, err := tahfidz.CreateBulk(ctx, admin, []service.TahfidzCommand{tahfidzCmd(materials[2], 70, models.TahfidzInProgress), tahfidzCmd(materials[2], 80, models.TahfidzCompleted)}); !errors.Is(err, service.ErrConflict) {
		t.Errorf("duplicate bulk Tahfidz error = %v, want conflict", err)
	}
	if got := countRows(t, db.db, "tahfidz_assessments"); got != tahfidzCount {
		t.Errorf("bulk Tahfidz left %d rows, want %d after rollback", got, tahfidzCount)
	}

	teacherID := fixture.teacher.ID.String()
	studentAcademic := service.NewStudentAcademicService(db.repos)
	if _, err := studentAcademic.SaveAttitude(ctx, admin, service.AttitudeCommand{StudentID: fixture.student.ID.String(), TeacherID: teacherID, AcademicYearID: fixture.year.ID.String(), SemesterID: fixture.semester.ID.String(), AttendanceValue: score(90), DisciplineValue: score(88), AssignmentValue: score(95)}); err != nil {
		t.Fatalf("attitude: %v", err)
	}
	for _, note := range []service.TeacherNoteCommand{
		{StudentID: fixture.student.ID.String(), TeacherID: teacherID, AcademicYearID: fixture.year.ID.String(), SemesterID: fixture.semester.ID.String(), NoteType: "TAHSIN", Content: "Bacaan berkembang"},
		{StudentID: fixture.student.ID.String(), TeacherID: teacherID, AcademicYearID: fixture.year.ID.String(), SemesterID: fixture.semester.ID.String(), NoteType: "TAHFIDZ", Content: "Murojaah rutin"},
		{StudentID: fixture.student.ID.String(), TeacherID: teacherID, AcademicYearID: fixture.year.ID.String(), SemesterID: fixture.semester.ID.String(), NoteType: "PEMBIMBING", Content: "Pertahankan semangat"},
	} {
		if _, err := studentAcademic.CreateTeacherNote(ctx, admin, note); err != nil {
			t.Fatalf("create note %s: %v", note.NoteType, err)
		}
	}
	reports := service.NewReportService(db.repos)
	report, err := reports.GenerateStudentReport(ctx, admin, fixture.student.ID, fixture.year.ID, fixture.semester.ID)
	if err != nil {
		t.Fatalf("generate report: %v", err)
	}
	if report.Academic.KKM != 75 || len(report.Tahsin) != 4 || len(report.Tahfidz) != 12 {
		t.Fatalf("report master/period data unexpected: %+v", report.Academic)
	}
	if report.Tahsin[0].Score == nil || *report.Tahsin[0].Score != 0 || report.Tahsin[0].Letter != "D" || report.Tahsin[0].MeetsKKM == nil || *report.Tahsin[0].MeetsKKM {
		t.Errorf("score zero report grade incorrect: %+v", report.Tahsin[0])
	}
	if report.Tahsin[1].Score == nil || *report.Tahsin[1].Score != 100 || report.Tahsin[1].Letter != "A" {
		t.Errorf("score 100 report grade incorrect: %+v", report.Tahsin[1])
	}
	if report.Tahsin[2].Score == nil || *report.Tahsin[2].Score != 82 || report.Tahsin[2].Letter != "C" {
		t.Errorf("score 82 report grade incorrect: %+v", report.Tahsin[2])
	}
	if report.Tahsin[3].Score == nil || *report.Tahsin[3].Score != 83 || report.Tahsin[3].Letter != "B" {
		t.Errorf("score 83 report grade incorrect: %+v", report.Tahsin[3])
	}
	if report.Tahfidz[0].Score == nil || *report.Tahfidz[0].Score != 0 || report.Tahfidz[0].Status != models.TahfidzInProgress {
		t.Errorf("Tahfidz report row incorrect: %+v", report.Tahfidz[0])
	}
	if report.Tahfidz[1].Score == nil || *report.Tahfidz[1].Score != 100 || report.Tahfidz[1].Letter != "A" || report.Tahfidz[1].Status != models.TahfidzCompleted {
		t.Errorf("Tahfidz score 100 report row incorrect: %+v", report.Tahfidz[1])
	}
	if report.Attendance.Present != 1 || report.Attendance.Sick != 1 || report.Attendance.Permission != 1 || report.Attendance.Percentage < 33.33 || report.Attendance.Percentage > 33.34 {
		t.Errorf("report attendance = %+v", report.Attendance)
	}
	if report.Attitude.Attendance == nil || *report.Attitude.Attendance != 90 || report.Notes.Advisor != "Pertahankan semangat" {
		t.Errorf("report attitude/notes missing: %+v %+v", report.Attitude, report.Notes)
	}
	if _, err := reports.GenerateStudentReport(ctx, admin, uuid.New(), fixture.year.ID, fixture.semester.ID); !errors.Is(err, service.ErrNotFound) {
		t.Errorf("unknown report student error = %v, want not found", err)
	}

	otherTeacherUser, err := db.repos.Users.FindByUsername(ctx, "guru2")
	if err != nil {
		t.Fatal(err)
	}
	otherTeacher, err := db.repos.Teachers.FindByUserID(ctx, otherTeacherUser.ID)
	if err != nil {
		t.Fatal(err)
	}
	guruActor := jwt.Principal{Role: models.RoleGuru, TeacherID: &otherTeacher.ID}
	if _, err := reports.GenerateStudentReport(ctx, guruActor, fixture.student.ID, fixture.year.ID, fixture.semester.ID); !errors.Is(err, service.ErrForbidden) {
		t.Errorf("unassigned teacher report error = %v, want forbidden", err)
	}
	command := attendanceCommands[0]
	command.AttendanceDate = baseDate.AddDate(0, 0, 3).Format("2006-01-02")
	if _, err := attendanceService.Create(ctx, guruActor, command); !errors.Is(err, service.ErrForbidden) {
		t.Errorf("unassigned teacher attendance error = %v, want forbidden", err)
	}
	if _, err := assessments.Create(ctx, jwt.Principal{Role: models.RoleKepala}, assessment(categories[3], 90)); !errors.Is(err, service.ErrForbidden) {
		t.Errorf("KEPALA write error = %v, want forbidden", err)
	}
}

type academicFixture struct {
	student  *models.Student
	teacher  *models.Teacher
	group    *models.HalaqohGroup
	year     *models.AcademicYear
	semester *models.Semester
}

func createFixture(t *testing.T, db testDatabase, nis string) academicFixture {
	t.Helper()
	ctx := context.Background()
	students := service.NewStudentService(db.repos)
	student, err := students.Create(ctx, jwt.Principal{Role: models.RoleAdmin}, service.StudentCommand{NIS: nis, FullName: "Test Student"})
	if err != nil {
		t.Fatal(err)
	}
	user, err := db.repos.Users.FindByUsername(ctx, "guru1")
	if err != nil {
		t.Fatal(err)
	}
	teacher, err := db.repos.Teachers.FindByUserID(ctx, user.ID)
	if err != nil {
		t.Fatal(err)
	}
	year, err := db.repos.Academic.ActiveYear(ctx)
	if err != nil {
		t.Fatal(err)
	}
	semesters, _, err := db.repos.Academic.ListSemesters(ctx, &year.ID, "", repository.PageRequest{Page: 1, Limit: 100, Sort: "start_date", Order: "ASC"})
	if err != nil || len(semesters) == 0 {
		t.Fatalf("load semesters: %v", err)
	}
	group, err := service.NewHalaqohService(db.repos, db.tx).Create(ctx, jwt.Principal{Role: models.RoleAdmin}, service.HalaqohCommand{Name: "Test Halaqoh", TeacherID: teacher.ID, AcademicYearID: year.ID, SemesterID: semesters[0].ID, StudentIDs: []uuid.UUID{student.ID}})
	if err != nil {
		t.Fatal(err)
	}
	return academicFixture{student: student, teacher: teacher, group: group, year: year, semester: &semesters[0]}
}

func countRows(t *testing.T, db *gorm.DB, table string) int64 {
	t.Helper()
	var count int64
	if err := db.Table(table).Count(&count).Error; err != nil {
		t.Fatal(fmt.Errorf("count %s: %w", table, err))
	}
	return count
}
