package handler

import (
	"net/http"

	"github.com/gin-gonic/gin"
	"github.com/google/uuid"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

type halaqohUpdateRequest struct {
	Name        string `json:"name" binding:"required,max=120"`
	Description string `json:"description"`
	IsActive    *bool  `json:"is_active"`
}

func (h *Handlers) ListHalaqoh(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	yearID, ok := queryUUID(c, "academic_year_id")
	if !ok {
		return
	}
	semesterID, ok := queryUUID(c, "semester_id")
	if !ok {
		return
	}
	rows, meta, err := h.Halaqoh.List(c.Request.Context(), actor(c), yearID, semesterID, page, c.Query("search"))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data halaqoh berhasil diambil", rows, meta)
}
func (h *Handlers) CreateHalaqoh(c *gin.Context) {
	var req dto.HalaqohRequest
	if !bindJSON(c, &req) {
		return
	}
	teacherID, _ := uuid.Parse(req.TeacherID)
	yearID, _ := uuid.Parse(req.AcademicYearID)
	semesterID, _ := uuid.Parse(req.SemesterID)
	studentIDs, _ := dto.UUIDs(req.StudentIDs)
	row, err := h.Halaqoh.Create(c.Request.Context(), actor(c), service.HalaqohCommand{Name: req.Name, TeacherID: teacherID, AcademicYearID: yearID, SemesterID: semesterID, Description: req.Description, IsActive: req.IsActive, StudentIDs: studentIDs})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Halaqoh berhasil dibuat", row, gin.H{})
}
func (h *Handlers) GetHalaqoh(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	row, err := h.Halaqoh.Get(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data halaqoh berhasil diambil", row, gin.H{})
}
func (h *Handlers) UpdateHalaqoh(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req halaqohUpdateRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Halaqoh.UpdateDetails(c.Request.Context(), actor(c), id, req.Name, req.Description, req.IsActive)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Halaqoh berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteHalaqoh(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Halaqoh.Deactivate(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}
func (h *Handlers) ListHalaqohMembers(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	rows, meta, err := h.Halaqoh.ListMembers(c.Request.Context(), actor(c), id, page, c.Query("search"))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Anggota halaqoh berhasil diambil", rows, meta)
}
func (h *Handlers) AddHalaqohMembers(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.HalaqohMembersRequest
	if !bindJSON(c, &req) {
		return
	}
	studentIDs, _ := dto.UUIDs(req.StudentIDs)
	if err := h.Halaqoh.AddMembers(c.Request.Context(), actor(c), id, studentIDs); err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Anggota berhasil ditambahkan", gin.H{}, gin.H{})
}
func (h *Handlers) RemoveHalaqohMember(c *gin.Context) {
	groupID, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	studentID, err := uuid.Parse(c.Param("studentId"))
	if err != nil {
		response.Failure(c, 400, "Parameter tidak valid", map[string][]string{"studentId": {"format UUID tidak valid"}})
		return
	}
	if err := h.Halaqoh.RemoveMember(c.Request.Context(), actor(c), groupID, studentID); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}
