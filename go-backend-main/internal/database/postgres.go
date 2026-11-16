package database

import (
	"fmt"
	"net"
	"net/url"

	"gorm.io/driver/postgres"
	"gorm.io/gorm"
	"halaqoh-api/internal/config"
)

func OpenPostgres(cfg config.Database) (*gorm.DB, error) {
	dsn := url.URL{Scheme: "postgres", Host: net.JoinHostPort(cfg.Host, cfg.Port), Path: cfg.Name, User: url.UserPassword(cfg.User, cfg.Password)}
	query := dsn.Query()
	query.Set("sslmode", cfg.SSLMode)
	query.Set("TimeZone", "UTC")
	dsn.RawQuery = query.Encode()
	db, err := gorm.Open(postgres.Open(dsn.String()), &gorm.Config{})
	if err != nil {
		return nil, fmt.Errorf("connect to PostgreSQL: %w", err)
	}
	return db, nil
}
