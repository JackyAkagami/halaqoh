package integration_test

import (
	"context"
	"fmt"
	"net/url"
	"os"
	"path/filepath"
	"strings"
	"testing"

	"github.com/google/uuid"
	"gorm.io/driver/postgres"
	"gorm.io/gorm"
	"halaqoh-api/internal/repository"
	"halaqoh-api/internal/seed"
)

type testDatabase struct {
	db    *gorm.DB
	repos *repository.Repositories
	tx    *repository.TransactionManager
}

func openTestDatabase(t *testing.T) testDatabase {
	t.Helper()
	dsn := os.Getenv("TEST_DATABASE_URL")
	if dsn == "" {
		t.Skip("set TEST_DATABASE_URL to run isolated PostgreSQL integration tests")
	}
	t.Setenv("SEED_ADMIN_PASSWORD", "integration-admin-secret")
	t.Setenv("SEED_GURU1_PASSWORD", "integration-guru-one-secret")
	t.Setenv("SEED_GURU2_PASSWORD", "integration-guru-two-secret")
	t.Setenv("SEED_KEPALA_PASSWORD", "integration-kepala-secret")

	parsed, err := url.Parse(dsn)
	if err != nil {
		t.Fatalf("parse TEST_DATABASE_URL: %v", err)
	}
	adminDB, err := gorm.Open(postgres.Open(dsn), &gorm.Config{})
	if err != nil {
		t.Fatalf("connect test database: %v", err)
	}
	adminSQL, err := adminDB.DB()
	if err != nil {
		t.Fatal(err)
	}
	schema := "test_" + strings.ReplaceAll(uuid.NewString(), "-", "")
	if err := adminDB.Exec(fmt.Sprintf(`CREATE SCHEMA "%s"`, schema)).Error; err != nil {
		t.Fatalf("create isolated schema: %v", err)
	}

	query := parsed.Query()
	query.Set("options", "-c search_path="+schema+",public")
	parsed.RawQuery = query.Encode()
	db, err := gorm.Open(postgres.Open(parsed.String()), &gorm.Config{})
	if err != nil {
		_ = adminDB.Exec(fmt.Sprintf(`DROP SCHEMA "%s" CASCADE`, schema)).Error
		_ = adminSQL.Close()
		t.Fatalf("connect isolated schema: %v", err)
	}
	sqlDB, err := db.DB()
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() {
		_ = sqlDB.Close()
		_ = adminDB.Exec(fmt.Sprintf(`DROP SCHEMA "%s" CASCADE`, schema)).Error
		_ = adminSQL.Close()
	})

	migration, err := os.ReadFile(filepath.Join("..", "..", "migrations", "000001_initial_schema.up.sql"))
	if err != nil {
		t.Fatalf("read initial migration: %v", err)
	}
	for _, statement := range strings.Split(string(migration), ";") {
		statement = strings.TrimSpace(statement)
		if statement == "" {
			continue
		}
		if err := db.Exec(statement).Error; err != nil {
			t.Fatalf("apply migration statement %q: %v", statement, err)
		}
	}
	if err := seed.Run(context.Background(), db); err != nil {
		t.Fatalf("seed test schema: %v", err)
	}
	return testDatabase{db: db, repos: repository.NewRepositories(db), tx: repository.NewTransactionManager(db)}
}
