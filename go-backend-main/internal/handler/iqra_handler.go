package handler

import (
	"net/http"

	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) ListIqra(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	studentID, ok := queryUUID(c, "student_id")
	if !ok {
		return
	}
	groupID, ok := queryUUID(c, "halaqoh_id")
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
	rows, meta, err := h.Iqra.List(c.Request.Context(), actor(c), studentID, groupID, yearID, semesterID, c.Query("search"), page)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data progres Iqra berhasil diambil", rows, meta)
}
func (h *Handlers) CreateIqra(c *gin.Context) {
	var req dto.IqraRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Iqra.Create(c.Request.Context(), actor(c), iqraCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Progres Iqra berhasil dicatat", row, gin.H{})
}
func (h *Handlers) GetIqra(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	row, err := h.Iqra.Get(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data progres Iqra berhasil diambil", row, gin.H{})
}
func (h *Handlers) UpdateIqra(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.IqraRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Iqra.Update(c.Request.Context(), actor(c), id, iqraCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Progres Iqra berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteIqra(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Iqra.Delete(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}
func iqraCommand(req dto.IqraRequest) service.IqraCommand {
	return service.IqraCommand{StudentID: req.StudentID, GroupID: req.HalaqohGroupID, TeacherID: req.TeacherID, Level: req.IqraLevel, StartDate: req.StartDate, CompletionDate: req.CompletionDate, LastPage: req.LastPage, Status: req.Status, Note: req.Note}
}
