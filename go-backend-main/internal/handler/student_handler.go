package handler

import (
	"net/http"
	"strconv"

	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/repository"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) ListStudents(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	classID, ok := queryUUID(c, "class_id")
	if !ok {
		return
	}
	halaqohID, ok := queryUUID(c, "halaqoh_id")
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
	rows, meta, err := h.Students.List(c.Request.Context(), actor(c), repository.StudentFilter{Search: c.Query("search"), ClassID: classID, HalaqohID: halaqohID, Active: active, Page: page})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Data siswa berhasil diambil", rows, meta)
}
func (h *Handlers) CreateStudent(c *gin.Context) {
	var req dto.StudentRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Students.Create(c.Request.Context(), actor(c), studentCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusCreated, "Siswa berhasil dibuat", row, gin.H{})
}
func (h *Handlers) GetStudent(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	row, err := h.Students.Get(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Data siswa berhasil diambil", row, gin.H{})
}
func (h *Handlers) UpdateStudent(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.StudentRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Students.Update(c.Request.Context(), actor(c), id, studentCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Siswa berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteStudent(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Students.Deactivate(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}
func studentCommand(req dto.StudentRequest) service.StudentCommand {
	return service.StudentCommand{NIS: req.NIS, NISN: req.NISN, FullName: req.FullName, Gender: req.Gender, BirthPlace: req.BirthPlace, BirthDate: req.BirthDate, Address: req.Address, ParentName: req.ParentName, ParentPhone: req.ParentPhone, IsActive: req.IsActive}
}
