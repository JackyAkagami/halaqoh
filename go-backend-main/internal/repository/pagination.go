package repository

import (
	"math"

	"gorm.io/gorm"
)

const (
	DefaultPage  = 1
	DefaultLimit = 20
	MaxLimit     = 100
)

// PageRequest contains user-facing pagination and ordering input. Repositories
// must map Sort to an explicit column allowlist before using it in SQL.
type PageRequest struct {
	Page  int
	Limit int
	Sort  string
	Order string
}

type PageMeta struct {
	Page       int   `json:"page"`
	Limit      int   `json:"limit"`
	Total      int64 `json:"total"`
	TotalPages int   `json:"total_pages"`
}

func (p PageRequest) Normalize() PageRequest {
	if p.Page < 1 {
		p.Page = DefaultPage
	}
	if p.Limit < 1 {
		p.Limit = DefaultLimit
	}
	if p.Limit > MaxLimit {
		p.Limit = MaxLimit
	}
	return p
}

func NewPageMeta(page PageRequest, total int64) PageMeta {
	page = page.Normalize()
	return PageMeta{Page: page.Page, Limit: page.Limit, Total: total, TotalPages: int(math.Ceil(float64(total) / float64(page.Limit)))}
}

func applyOrdering(query *gorm.DB, page PageRequest, allowed map[string]string) *gorm.DB {
	page = page.Normalize()
	column, ok := allowed[page.Sort]
	if !ok {
		column = allowed[""]
	}
	direction := "ASC"
	if page.Order == "desc" || page.Order == "DESC" {
		direction = "DESC"
	}
	if column == "" {
		return query
	}
	return query.Order(column + " " + direction)
}
