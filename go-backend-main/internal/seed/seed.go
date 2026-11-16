package seed

import (
	"context"
	"errors"
	"fmt"
	"os"
	"strconv"
	"time"

	"golang.org/x/crypto/bcrypt"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
)

type accountSeed struct {
	Username    string
	Email       string
	FullName    string
	Role        string
	PasswordEnv string
	TeacherNIP  string
}

// Run inserts missing startup accounts and master records in one transaction.
// Existing records are deliberately retained so rerunning seed never resets
// passwords or overwrites customized master data.
func Run(ctx context.Context, db *gorm.DB) error {
	startYear, err := academicYearStart()
	if err != nil {
		return err
	}
	accounts := []accountSeed{
		{Username: "admin", Email: "admin@halaqoh.local", FullName: "Administrator", Role: models.RoleAdmin, PasswordEnv: "SEED_ADMIN_PASSWORD"},
		{Username: "guru1", Email: "guru1@halaqoh.local", FullName: "Guru 1", Role: models.RoleGuru, PasswordEnv: "SEED_GURU1_PASSWORD", TeacherNIP: "SEED-GURU-001"},
		{Username: "guru2", Email: "guru2@halaqoh.local", FullName: "Guru 2", Role: models.RoleGuru, PasswordEnv: "SEED_GURU2_PASSWORD", TeacherNIP: "SEED-GURU-002"},
		{Username: "kepala", Email: "kepala@halaqoh.local", FullName: "Kepala Program", Role: models.RoleKepala, PasswordEnv: "SEED_KEPALA_PASSWORD"},
	}
	return db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {
		for _, account := range accounts {
			if err := seedAccount(ctx, tx, account, os.Getenv(account.PasswordEnv)); err != nil {
				return err
			}
		}
		year, err := seedAcademicYear(ctx, tx, startYear)
		if err != nil {
			return err
		}
		if err := seedSemesters(ctx, tx, year, startYear); err != nil {
			return err
		}
		if err := seedCategories(ctx, tx); err != nil {
			return err
		}
		if err := seedTahfidzMaterials(ctx, tx); err != nil {
			return err
		}
		if err := seedGradeScale(ctx, tx); err != nil {
			return err
		}
		return nil
	})
}

func academicYearStart() (int, error) {
	if value := os.Getenv("SEED_ACADEMIC_YEAR_START"); value != "" {
		year, err := strconv.Atoi(value)
		if err != nil || year < 1900 || year > 2200 {
			return 0, errors.New("SEED_ACADEMIC_YEAR_START must be a year between 1900 and 2200")
		}
		return year, nil
	}
	now := time.Now()
	if now.Month() < time.July {
		return now.Year() - 1, nil
	}
	return now.Year(), nil
}

func seedAccount(ctx context.Context, db *gorm.DB, data accountSeed, password string) error {
	var user models.User
	err := db.WithContext(ctx).Where("username = ?", data.Username).First(&user).Error
	if errors.Is(err, gorm.ErrRecordNotFound) {
		if len(password) < 8 || len(password) > 72 {
			return fmt.Errorf("%s must contain 8 to 72 characters", data.PasswordEnv)
		}
		hash, err := bcrypt.GenerateFromPassword([]byte(password), bcrypt.DefaultCost)
		if err != nil {
			return err
		}
		user = models.User{Username: data.Username, Email: data.Email, PasswordHash: string(hash), FullName: data.FullName, Role: data.Role, IsActive: true}
		if err := db.WithContext(ctx).Omit("Teacher").Create(&user).Error; err != nil {
			return fmt.Errorf("create seed user %s: %w", data.Username, err)
		}
	} else if err != nil {
		return err
	} else if user.Role != data.Role {
		return fmt.Errorf("seed user %q exists with role %s; expected %s", data.Username, user.Role, data.Role)
	}
	if data.Role == models.RoleGuru {
		var teacher models.Teacher
		err := db.WithContext(ctx).Where("user_id = ?", user.ID).First(&teacher).Error
		if errors.Is(err, gorm.ErrRecordNotFound) {
			teacher = models.Teacher{UserID: user.ID, NIP: data.TeacherNIP, FullName: data.FullName, IsActive: true}
			if err := db.WithContext(ctx).Create(&teacher).Error; err != nil {
				return fmt.Errorf("create teacher profile for %s: %w", data.Username, err)
			}
		} else if err != nil {
			return err
		}
	}
	return nil
}

func seedAcademicYear(ctx context.Context, db *gorm.DB, startYear int) (*models.AcademicYear, error) {
	name := fmt.Sprintf("%d/%d", startYear, startYear+1)
	var year models.AcademicYear
	err := db.WithContext(ctx).Where("name = ?", name).First(&year).Error
	if err == nil {
		return &year, nil
	}
	if !errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, err
	}
	var active models.AcademicYear
	activeErr := db.WithContext(ctx).Where("is_active = true").First(&active).Error
	if activeErr != nil && !errors.Is(activeErr, gorm.ErrRecordNotFound) {
		return nil, activeErr
	}
	year = models.AcademicYear{Name: name, StartYear: startYear, EndYear: startYear + 1, IsActive: errors.Is(activeErr, gorm.ErrRecordNotFound)}
	if err := db.WithContext(ctx).Create(&year).Error; err != nil {
		return nil, fmt.Errorf("create academic year %s: %w", name, err)
	}
	return &year, nil
}

func seedSemesters(ctx context.Context, db *gorm.DB, year *models.AcademicYear, startYear int) error {
	utc := time.UTC
	semesters := []models.Semester{
		{AcademicYearID: year.ID, Name: "Semester 1", Code: "S1", StartDate: time.Date(startYear, time.July, 1, 0, 0, 0, 0, utc), EndDate: time.Date(startYear, time.December, 31, 0, 0, 0, 0, utc)},
		{AcademicYearID: year.ID, Name: "Semester 2", Code: "S2", StartDate: time.Date(startYear+1, time.January, 1, 0, 0, 0, 0, utc), EndDate: time.Date(startYear+1, time.June, 30, 0, 0, 0, 0, utc)},
	}
	for _, semester := range semesters {
		var existing models.Semester
		err := db.WithContext(ctx).Where("academic_year_id = ? AND code = ?", year.ID, semester.Code).First(&existing).Error
		if err == nil {
			continue
		}
		if !errors.Is(err, gorm.ErrRecordNotFound) {
			return err
		}
		if err := db.WithContext(ctx).Create(&semester).Error; err != nil {
			return fmt.Errorf("create %s: %w", semester.Name, err)
		}
	}
	return nil
}

func seedCategories(ctx context.Context, db *gorm.DB) error {
	categories := []models.AssessmentCategory{
		{Code: "TAHSIN_KELANCARAN", Name: "Kelancaran", Type: models.AssessmentTahsin, MinScore: 0, MaxScore: 100, Sequence: 1, IsActive: true},
		{Code: "TAHSIN_MAKHORIJUL", Name: "Makhorijul Huruf", Type: models.AssessmentTahsin, MinScore: 0, MaxScore: 100, Sequence: 2, IsActive: true},
		{Code: "TAHSIN_TAJWID", Name: "Tajwid", Type: models.AssessmentTahsin, MinScore: 0, MaxScore: 100, Sequence: 3, IsActive: true},
		{Code: "TAHSIN_BACAAN_TERAKHIR", Name: "Bacaan Terakhir", Type: models.AssessmentTahsin, MinScore: 0, MaxScore: 100, Sequence: 4, IsActive: true},
	}
	for _, category := range categories {
		var existing models.AssessmentCategory
		err := db.WithContext(ctx).Where("code = ?", category.Code).First(&existing).Error
		if err == nil {
			continue
		}
		if !errors.Is(err, gorm.ErrRecordNotFound) {
			return err
		}
		if err := db.WithContext(ctx).Create(&category).Error; err != nil {
			return fmt.Errorf("create assessment category %s: %w", category.Code, err)
		}
	}
	return nil
}

func seedTahfidzMaterials(ctx context.Context, db *gorm.DB) error {
	materials := []models.TahfidzMaterial{
		{Code: "AN_NABA", Name: "An-Naba", Sequence: 1, SurahNumber: 78, IsActive: true},
		{Code: "AN_NAZIAT", Name: "An-Nazi'at", Sequence: 2, SurahNumber: 79, IsActive: true},
		{Code: "ABASA", Name: "Abasa", Sequence: 3, SurahNumber: 80, IsActive: true},
		{Code: "AT_TAKWIR", Name: "At-Takwir", Sequence: 4, SurahNumber: 81, IsActive: true},
		{Code: "AL_INFITHAR", Name: "Al-Infithar", Sequence: 5, SurahNumber: 82, IsActive: true},
		{Code: "AL_MUTAFFIFIN", Name: "Al-Muthaffifin", Sequence: 6, SurahNumber: 83, IsActive: true},
		{Code: "AL_INSYIQAQ", Name: "Al-Insyiqaq", Sequence: 7, SurahNumber: 84, IsActive: true},
		{Code: "AL_BURUJ", Name: "Al-Buruj", Sequence: 8, SurahNumber: 85, IsActive: true},
		{Code: "AT_TARIQ", Name: "At-Thariq", Sequence: 9, SurahNumber: 86, IsActive: true},
		{Code: "AL_A'LA", Name: "Al-A'la", Sequence: 10, SurahNumber: 87, IsActive: true},
		{Code: "AL_GHASIYAH", Name: "Al-Ghasiyah", Sequence: 11, SurahNumber: 88, IsActive: true},
		{Code: "AL_FAJR", Name: "Al-Fajr", Sequence: 12, SurahNumber: 89, IsActive: true},
	}
	for _, material := range materials {
		var existing models.TahfidzMaterial
		err := db.WithContext(ctx).Where("code = ?", material.Code).First(&existing).Error
		if err == nil {
			continue
		}
		if !errors.Is(err, gorm.ErrRecordNotFound) {
			return err
		}
		if err := db.WithContext(ctx).Create(&material).Error; err != nil {
			return fmt.Errorf("create Tahfidz material %s: %w", material.Code, err)
		}
	}
	return nil
}

func seedGradeScale(ctx context.Context, db *gorm.DB) error {
	var scale models.GradeScale
	err := db.WithContext(ctx).Where("academic_year_id IS NULL AND is_default = true").First(&scale).Error
	if errors.Is(err, gorm.ErrRecordNotFound) {
		scale = models.GradeScale{Name: "Default", PassingScore: 75, IsDefault: true}
		if err := db.WithContext(ctx).Create(&scale).Error; err != nil {
			return fmt.Errorf("create default grade scale: %w", err)
		}
	} else if err != nil {
		return err
	}
	bands := []models.GradeScaleBand{
		{MinScore: 92, MaxScore: 100, Letter: "A", Description: "Sangat Baik"},
		{MinScore: 83, MaxScore: 91.99, Letter: "B", Description: "Baik"},
		{MinScore: 75, MaxScore: 82.99, Letter: "C", Description: "Cukup"},
		{MinScore: 0, MaxScore: 74.99, Letter: "D", Description: "Perlu Bimbingan"},
	}
	for _, band := range bands {
		var existing models.GradeScaleBand
		err := db.WithContext(ctx).Where("grade_scale_id = ? AND min_score = ?", scale.ID, band.MinScore).First(&existing).Error
		if err == nil {
			if existing.MaxScore != band.MaxScore || existing.Letter != band.Letter || existing.Description != band.Description {
				return fmt.Errorf("grade scale band at %v conflicts with seed defaults", band.MinScore)
			}
			continue
		}
		if !errors.Is(err, gorm.ErrRecordNotFound) {
			return err
		}
		band.GradeScaleID = scale.ID
		if err := db.WithContext(ctx).Create(&band).Error; err != nil {
			return fmt.Errorf("create grade scale band %s: %w", band.Letter, err)
		}
	}
	return nil
}
