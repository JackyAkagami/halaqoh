package handler

import (
	"net/http"
	"strconv"

	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) ListTeachers(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	var active *bool
	if raw := c.Query("is_active"); raw != "" {
		parsed, err := strconv.ParseBool(raw)
		if err != nil {
			response.Failure(c, 400, "Filter tidak valid", map[string][]string{"is_active": {"harus true atau false"}})
			return
		}
		active = &parsed
	}
	rows, meta, err := h.Teachers.List(c.Request.Context(), actor(c), c.Query("search"), active, page)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Data guru berhasil diambil", rows, meta)
}
func (h *Handlers) CreateTeacher(c *gin.Context) {
	var req dto.TeacherRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Teachers.Create(c.Request.Context(), actor(c), service.TeacherCommand{UserID: req.UserID, NIP: req.NIP, FullName: req.FullName, Phone: req.Phone, IsActive: req.IsActive})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusCreated, "Guru berhasil dibuat", row, gin.H{})
}
func (h *Handlers) GetTeacher(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	row, err := h.Teachers.Get(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Data guru berhasil diambil", row, gin.H{})
}
func (h *Handlers) UpdateTeacher(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.TeacherRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Teachers.Update(c.Request.Context(), actor(c), id, service.TeacherCommand{UserID: req.UserID, NIP: req.NIP, FullName: req.FullName, Phone: req.Phone, IsActive: req.IsActive})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Guru berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteTeacher(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Teachers.Deactivate(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}
