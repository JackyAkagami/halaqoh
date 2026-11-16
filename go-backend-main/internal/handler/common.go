package handler

import (
	"errors"
	"net/http"
	"reflect"
	"strconv"
	"strings"
	"time"

	"github.com/gin-gonic/gin"
	playground "github.com/go-playground/validator/v10"
	"github.com/google/uuid"
	"halaqoh-api/internal/middleware"
	"halaqoh-api/internal/repository"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
	requestValidator "halaqoh-api/pkg/validator"
)

func actor(c *gin.Context) service.Actor {
	p, _ := middleware.PrincipalFromContext(c.Request.Context())
	return p
}

func bindJSON(c *gin.Context, dst any) bool {
	if err := requestValidator.BindJSON(c, dst); err != nil {
		var violations playground.ValidationErrors
		if errors.As(err, &violations) {
			fields := make(map[string][]string)
			for _, violation := range violations {
				field := jsonField(dst, violation.StructField())
				fields[field] = append(fields[field], validationMessage(violation))
			}
			response.Failure(c, http.StatusUnprocessableEntity, "Validation error", fields)
		} else {
			response.Failure(c, http.StatusBadRequest, "Body JSON tidak valid", map[string][]string{"body": {"format JSON tidak valid"}})
		}
		return false
	}
	return true
}

func jsonField(dst any, field string) string {
	t := reflect.TypeOf(dst)
	for t.Kind() == reflect.Pointer {
		t = t.Elem()
	}
	if f, ok := t.FieldByName(field); ok {
		if tag := strings.Split(f.Tag.Get("json"), ",")[0]; tag != "" && tag != "-" {
			return tag
		}
	}
	return strings.ToLower(field)
}

func validationMessage(e playground.FieldError) string {
	switch e.Tag() {
	case "required":
		return "field wajib diisi"
	case "email":
		return "format email tidak valid"
	case "uuid":
		return "format UUID tidak valid"
	case "min", "gte":
		return "nilai di bawah batas minimum"
	case "max", "lte":
		return "nilai melebihi batas maksimum"
	case "oneof":
		return "nilai tidak termasuk pilihan yang diizinkan"
	case "datetime":
		return "format tanggal harus YYYY-MM-DD"
	default:
		return "nilai tidak valid"
	}
}

func writeServiceError(c *gin.Context, err error) {
	var validation *service.ValidationErrors
	if errors.As(err, &validation) {
		response.Failure(c, http.StatusUnprocessableEntity, "Validation error", validation.Fields)
		return
	}
	switch {
	case errors.Is(err, service.ErrNotFound):
		response.Failure(c, http.StatusNotFound, "Data tidak ditemukan", nil)
	case errors.Is(err, service.ErrUnauthorized):
		response.Failure(c, http.StatusUnauthorized, "Autentikasi gagal", nil)
	case errors.Is(err, service.ErrForbidden):
		response.Failure(c, http.StatusForbidden, "Akses ditolak", nil)
	case errors.Is(err, service.ErrConflict):
		response.Failure(c, http.StatusConflict, "Data bertentangan atau sudah digunakan", nil)
	case errors.Is(err, service.ErrBadRequest):
		response.Failure(c, http.StatusBadRequest, "Permintaan tidak valid", nil)
	case errors.Is(err, service.ErrValidation):
		response.Failure(c, http.StatusUnprocessableEntity, "Validation error", nil)
	default:
		response.Failure(c, http.StatusInternalServerError, "Terjadi kesalahan internal", nil)
	}
}

func pathUUID(c *gin.Context, name string) (uuid.UUID, bool) {
	id, err := uuid.Parse(c.Param(name))
	if err != nil {
		response.Failure(c, http.StatusBadRequest, "Parameter tidak valid", map[string][]string{name: {"format UUID tidak valid"}})
		return uuid.Nil, false
	}
	return id, true
}

func queryUUID(c *gin.Context, name string) (*uuid.UUID, bool) {
	raw := c.Query(name)
	if raw == "" {
		return nil, true
	}
	id, err := uuid.Parse(raw)
	if err != nil {
		response.Failure(c, http.StatusBadRequest, "Parameter tidak valid", map[string][]string{name: {"format UUID tidak valid"}})
		return nil, false
	}
	return &id, true
}

func pageQuery(c *gin.Context) (repository.PageRequest, bool) {
	page := repository.PageRequest{Page: 1, Limit: 20, Sort: c.Query("sort"), Order: c.Query("order")}
	if raw := c.Query("page"); raw != "" {
		n, err := strconv.Atoi(raw)
		if err != nil || n < 1 || n > 1000000 {
			response.Failure(c, http.StatusBadRequest, "Pagination tidak valid", map[string][]string{"page": {"harus integer antara 1 dan 1000000"}})
			return page, false
		}
		page.Page = n
	}
	if raw := c.Query("limit"); raw != "" {
		n, err := strconv.Atoi(raw)
		if err != nil || n < 1 {
			response.Failure(c, http.StatusBadRequest, "Pagination tidak valid", map[string][]string{"limit": {"harus berupa integer positif"}})
			return page, false
		}
		page.Limit = n
	}
	if page.Order != "" && !strings.EqualFold(page.Order, "asc") && !strings.EqualFold(page.Order, "desc") {
		response.Failure(c, http.StatusBadRequest, "Sort order tidak valid", map[string][]string{"order": {"gunakan asc atau desc"}})
		return page, false
	}
	return page.Normalize(), true
}

func parseDateQuery(c *gin.Context, key string) (*time.Time, bool) {
	raw := c.Query(key)
	if raw == "" {
		return nil, true
	}
	parsed, err := time.Parse("2006-01-02", raw)
	if err != nil {
		response.Failure(c, http.StatusBadRequest, "Tanggal tidak valid", map[string][]string{key: {"format harus YYYY-MM-DD"}})
		return nil, false
	}
	return &parsed, true
}
