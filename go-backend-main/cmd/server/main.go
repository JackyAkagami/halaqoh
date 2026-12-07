package main

import (
	"context"
	"errors"
	"fmt"
	"log"
	"net/http"
	"os"
	"os/signal"
	"strconv"
	"strings"
	"syscall"
	"time"

	"halaqoh-api/internal/config"
	"halaqoh-api/internal/database"
	"halaqoh-api/internal/handler"
	"halaqoh-api/internal/repository"
	"halaqoh-api/internal/routes"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/jwt"

	"github.com/gin-gonic/gin"
)

func main() {
	if err := run(); err != nil {
		log.Printf("server stopped: %v", err)
		os.Exit(1)
	}
}

func run() error {
	if err := config.LoadDotEnv(".env"); err != nil {
		return fmt.Errorf("load .env: %w", err)
	}

	appEnv := envOr("APP_ENV", "development")
	switch appEnv {
	case "development", "test":
		gin.SetMode(gin.DebugMode)
	case "production":
		gin.SetMode(gin.ReleaseMode)
	default:
		return fmt.Errorf("APP_ENV must be development, test, or production")
	}

	port := envOr("PORT", envOr("APP_PORT", "8080"))
	portNumber, err := strconv.Atoi(port)
	if err != nil || portNumber < 1 || portNumber > 65535 {
		return fmt.Errorf("APP_PORT must be an integer between 1 and 65535")
	}

	dbConfig, err := config.DatabaseFromEnv()
	if err != nil {
		return fmt.Errorf("database configuration: %w", err)
	}
	db, err := database.OpenPostgres(dbConfig)
	if err != nil {
		return err
	}
	sqlDB, err := db.DB()
	if err != nil {
		return fmt.Errorf("get PostgreSQL connection pool: %w", err)
	}
	defer func() {
		if err := sqlDB.Close(); err != nil {
			log.Printf("close PostgreSQL connection: %v", err)
		}
	}()

	connectCtx, cancelConnect := context.WithTimeout(context.Background(), 5*time.Second)
	defer cancelConnect()
	if err := sqlDB.PingContext(connectCtx); err != nil {
		return fmt.Errorf("ping PostgreSQL: %w", err)
	}

	accessLifetime, err := durationFromEnv("JWT_ACCESS_EXPIRES", 15*time.Minute)
	if err != nil {
		return err
	}
	refreshLifetime, err := durationFromEnv("JWT_REFRESH_EXPIRES", 7*24*time.Hour)
	if err != nil {
		return err
	}
	tokens, err := jwt.NewManager(os.Getenv("JWT_SECRET"), envOr("JWT_ISSUER", "halaqoh-api"), accessLifetime)
	if err != nil {
		return fmt.Errorf("JWT configuration: %w", err)
	}

	loginLimit, err := intFromEnv("LOGIN_RATE_LIMIT", 5)
	if err != nil || loginLimit < 1 {
		return fmt.Errorf("LOGIN_RATE_LIMIT must be a positive integer")
	}
	loginWindow, err := durationFromEnv("LOGIN_RATE_WINDOW", time.Minute)
	if err != nil {
		return err
	}

	repos := repository.NewRepositories(db)
	tx := repository.NewTransactionManager(db)
	auth, err := service.NewAuthService(repos, tx, tokens, refreshLifetime)
	if err != nil {
		return fmt.Errorf("configure authentication service: %w", err)
	}
	services := handler.Handlers{
		Auth:            auth,
		Users:           service.NewUserService(repos, tx),
		Students:        service.NewStudentService(repos),
		Teachers:        service.NewTeacherService(repos),
		Academic:        service.NewAcademicService(repos, tx),
		Halaqoh:         service.NewHalaqohService(repos, tx),
		Attendance:      service.NewAttendanceService(repos, tx),
		Iqra:            service.NewIqraService(repos),
		Assessments:     service.NewAssessmentService(repos, tx),
		Tahfidz:         service.NewTahfidzService(repos, tx),
		StudentAcademic: service.NewStudentAcademicService(repos),
		Reports:         service.NewReportService(repos),
	}

	engine := gin.New()
	routes.Register(engine, routes.Dependencies{
		Handlers:          handler.New(services),
		Tokens:            tokens,
		PrincipalResolver: auth,
		AllowedOrigins:    csvFromEnv("CORS_ALLOWED_ORIGINS", "http://localhost:3000,http://localhost:8081"),
		LoginLimit:        loginLimit,
		LoginWindow:       loginWindow,
	})

	server := &http.Server{
		Addr:              ":" + port,
		Handler:           engine,
		ReadHeaderTimeout: 5 * time.Second,
		ReadTimeout:       30 * time.Second,
		WriteTimeout:      60 * time.Second,
		IdleTimeout:       120 * time.Second,
		MaxHeaderBytes:    1 << 20,
	}

	serveErr := make(chan error, 1)
	go func() {
		log.Printf("starting Halaqoh API on %s (env=%s)", server.Addr, appEnv)
		serveErr <- server.ListenAndServe()
	}()

	shutdownCtx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
	defer stop()
	select {
	case err := <-serveErr:
		if errors.Is(err, http.ErrServerClosed) {
			return nil
		}
		return fmt.Errorf("HTTP server: %w", err)
	case <-shutdownCtx.Done():
		ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
		defer cancel()
		if err := server.Shutdown(ctx); err != nil {
			_ = server.Close()
			return fmt.Errorf("graceful shutdown: %w", err)
		}
		if err := <-serveErr; !errors.Is(err, http.ErrServerClosed) && err != nil {
			return fmt.Errorf("HTTP server: %w", err)
		}
		log.Print("HTTP server stopped")
		return nil
	}
}

func envOr(key, fallback string) string {
	if value := strings.TrimSpace(os.Getenv(key)); value != "" {
		return value
	}
	return fallback
}

func durationFromEnv(key string, fallback time.Duration) (time.Duration, error) {
	value := strings.TrimSpace(os.Getenv(key))
	if value == "" {
		return fallback, nil
	}
	duration, err := time.ParseDuration(value)
	if err != nil || duration <= 0 {
		return 0, fmt.Errorf("%s must be a positive Go duration (for example 15m or 168h)", key)
	}
	return duration, nil
}

func intFromEnv(key string, fallback int) (int, error) {
	value := strings.TrimSpace(os.Getenv(key))
	if value == "" {
		return fallback, nil
	}
	parsed, err := strconv.Atoi(value)
	if err != nil {
		return 0, fmt.Errorf("%s must be an integer", key)
	}
	return parsed, nil
}

func csvFromEnv(key, fallback string) []string {
	value := envOr(key, fallback)
	items := strings.Split(value, ",")
	result := make([]string, 0, len(items))
	for _, item := range items {
		if origin := strings.TrimSpace(item); origin != "" {
			result = append(result, origin)
		}
	}
	return result
}
