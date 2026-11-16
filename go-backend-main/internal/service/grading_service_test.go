package service

import (
	"errors"
	"fmt"
	"testing"

	"halaqoh-api/internal/models"
)

func testScale() models.GradeScale {
	return models.GradeScale{
		PassingScore: 75,
		Bands: []models.GradeScaleBand{
			{MinScore: 0, MaxScore: 74.99, Letter: "D", Description: "Perlu Bimbingan"},
			{MinScore: 75, MaxScore: 82.99, Letter: "C", Description: "Cukup"},
			{MinScore: 83, MaxScore: 91.99, Letter: "B", Description: "Baik"},
			{MinScore: 92, MaxScore: 100, Letter: "A", Description: "Sangat Baik"},
		},
	}
}

func TestGradeScaleEngineBoundaries(t *testing.T) {
	t.Parallel()
	tests := []struct {
		score               float64
		letter, description string
	}{
		{0, "D", "Perlu Bimbingan"}, {74, "D", "Perlu Bimbingan"},
		{74.99, "D", "Perlu Bimbingan"}, {75, "C", "Cukup"},
		{82.99, "C", "Cukup"}, {83, "B", "Baik"},
		{91.99, "B", "Baik"}, {92, "A", "Sangat Baik"}, {100, "A", "Sangat Baik"},
	}
	engine := NewGradeScaleEngine(testScale())
	for _, tt := range tests {
		t.Run(tt.letter+"/"+formatScore(tt.score), func(t *testing.T) {
			gotLetter, err := engine.GetLetterGrade(tt.score)
			if err != nil {
				t.Fatalf("GetLetterGrade(%v): %v", tt.score, err)
			}
			if gotLetter != tt.letter {
				t.Errorf("letter = %q, want %q", gotLetter, tt.letter)
			}
			gotDescription, err := engine.GetGradeDescription(tt.score)
			if err != nil {
				t.Fatalf("GetGradeDescription(%v): %v", tt.score, err)
			}
			if gotDescription != tt.description {
				t.Errorf("description = %q, want %q", gotDescription, tt.description)
			}
		})
	}
}

func TestGradeScaleEngineKKMAndInvalidScores(t *testing.T) {
	t.Parallel()
	engine := NewGradeScaleEngine(testScale())
	for _, tt := range []struct {
		score float64
		meets bool
	}{{74.99, false}, {75, true}, {100, true}} {
		result, err := engine.EvaluateScore(tt.score)
		if err != nil {
			t.Fatalf("EvaluateScore(%v): %v", tt.score, err)
		}
		if result.MeetsPassingScore != tt.meets {
			t.Errorf("score %v meets KKM = %v, want %v", tt.score, result.MeetsPassingScore, tt.meets)
		}
		if result.PassingScore != 75 {
			t.Errorf("KKM = %v, want 75", result.PassingScore)
		}
	}
	for _, score := range []float64{-0.01, 100.01} {
		if _, err := engine.EvaluateScore(score); !errors.Is(err, ErrValidation) {
			t.Errorf("score %v error = %v, want validation error", score, err)
		}
	}
}

func TestGradeScaleEngineRejectsMissingAndOverlappingBands(t *testing.T) {
	t.Parallel()
	if _, err := GetLetterGrade(50, models.GradeScale{}); !errors.Is(err, ErrNotFound) {
		t.Fatalf("missing bands error = %v, want ErrNotFound", err)
	}
	scale := testScale()
	scale.Bands[2].MinScore = 80
	if _, err := GetLetterGrade(50, scale); !errors.Is(err, ErrValidation) {
		t.Fatalf("overlap error = %v, want ErrValidation", err)
	}
}

func TestCombineAnnualReportsRecalculatesScoresAndAttendance(t *testing.T) {
	t.Parallel()
	one, two := 70.0, 80.0
	attitudeOne, attitudeTwo := 90.0, 80.0
	first := &StudentReport{
		Academic:   ReportAcademic{AcademicYear: "2026/2027", Semester: "Semester 1", KKM: 75},
		Tahsin:     []ReportGrade{{No: 1, Name: "Kelancaran", Score: &one}},
		Tahfidz:    []ReportTahfidz{{No: 1, Name: "An-Naba", Score: &one, Status: models.TahfidzInProgress}},
		Attitude:   ReportAttitude{Attendance: &attitudeOne},
		Attendance: ReportAttendance{Present: 20, Sick: 2, Permission: 1},
		Notes:      ReportNotes{Tahsin: "Perlu latihan"},
	}
	second := &StudentReport{
		Academic:   ReportAcademic{AcademicYear: "2026/2027", Semester: "Semester 2", KKM: 75},
		Tahsin:     []ReportGrade{{No: 1, Name: "Kelancaran", Score: &two}},
		Tahfidz:    []ReportTahfidz{{No: 1, Name: "An-Naba", Score: &two, Status: models.TahfidzCompleted}},
		Attitude:   ReportAttitude{Attendance: &attitudeTwo},
		Attendance: ReportAttendance{Present: 22, Sick: 1, Absent: 1},
		Notes:      ReportNotes{Tahsin: "Sudah meningkat"},
	}
	got, err := combineAnnualReports("2026/2027", []*StudentReport{first, second}, testScale())
	if err != nil {
		t.Fatal(err)
	}
	if got.Academic.Semester != "Tahunan" {
		t.Errorf("semester = %q, want Tahunan", got.Academic.Semester)
	}
	if got.Tahsin[0].Score == nil || *got.Tahsin[0].Score != 75 {
		t.Errorf("annual Tahsin score = %v, want 75", got.Tahsin[0].Score)
	}
	if got.Tahsin[0].Letter != "C" || got.Tahsin[0].MeetsKKM == nil || !*got.Tahsin[0].MeetsKKM {
		t.Errorf("annual grade did not recalculate at KKM: %+v", got.Tahsin[0])
	}
	if got.Tahfidz[0].Status != models.TahfidzCompleted {
		t.Errorf("Tahfidz status = %s, want COMPLETED", got.Tahfidz[0].Status)
	}
	if got.Attendance.Present != 42 || got.Attendance.Sick != 3 || got.Attendance.Permission != 1 || got.Attendance.Absent != 1 {
		t.Errorf("annual attendance totals = %+v", got.Attendance)
	}
	if got.Attendance.Percentage != 89.36 {
		t.Errorf("annual attendance percentage = %v, want 89.36", got.Attendance.Percentage)
	}
	if got.Attitude.Attendance == nil || *got.Attitude.Attendance != 85 {
		t.Errorf("annual attitude average = %v, want 85", got.Attitude.Attendance)
	}
	if got.Notes.Tahsin != "Semester 1: Perlu latihan\nSemester 2: Sudah meningkat" {
		t.Errorf("annual notes = %q", got.Notes.Tahsin)
	}
}

func formatScore(score float64) string { return fmt.Sprintf("%g", score) }
