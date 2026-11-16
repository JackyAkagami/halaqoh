package main

import (
	"context"
	"log"
	"time"

	"halaqoh-api/internal/config"
	"halaqoh-api/internal/database"
	"halaqoh-api/internal/seed"
)

func main() {
	if err := config.LoadDotEnv(".env"); err != nil {
		log.Fatalf("load environment: %v", err)
	}
	dbConfig, err := config.DatabaseFromEnv()
	if err != nil {
		log.Fatal(err)
	}
	db, err := database.OpenPostgres(dbConfig)
	if err != nil {
		log.Fatal(err)
	}
	sqlDB, err := db.DB()
	if err != nil {
		log.Fatal(err)
	}
	defer sqlDB.Close()
	ctx, cancel := context.WithTimeout(context.Background(), 2*time.Minute)
	defer cancel()
	if err := seed.Run(ctx, db); err != nil {
		log.Fatalf("seed database: %v", err)
	}
	log.Print("database seed completed")
}
