package handler

import (
	"net/http"

	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/repository"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) ListAssessmentCategories(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	rows, meta, err := h.Assessments.ListCategories(c.Request.Context(), actor(c), c.Query("type"), c.Query("search"), page)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Kategori penilaian berhasil diambil", rows, meta)
}
func (h *Handlers) CreateAssessmentCategory(c *gin.Context) {
	var req dto.CategoryRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Assessments.CreateCategory(c.Request.Context(), actor(c), categoryCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Kategori penilaian berhasil dibuat", row, gin.H{})
}
func (h *Handlers) UpdateAssessmentCategory(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.CategoryRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Assessments.UpdateCategory(c.Request.Context(), actor(c), id, categoryCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Kategori penilaian berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteAssessmentCategory(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Assessments.DeleteCategory(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func (h *Handlers) CreateAssessment(c *gin.Context) {
	var req dto.AssessmentRequest
	if !bindJSON(c, &req) {
		return
	}
	cmd, ok := assessmentCommand(req, c)
	if !ok {
		return
	}
	row, err := h.Assessments.Create(c.Request.Context(), actor(c), cmd)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Penilaian Tahsin berhasil disimpan", row, gin.H{})
}
func (h *Handlers) CreateAssessmentBulk(c *gin.Context) {
	var req dto.AssessmentBulkRequest
	if !bindJSON(c, &req) {
		return
	}
	commands := make([]service.AssessmentCommand, 0, len(req.Items))
	for _, item := range req.Items {
		if item.Score == nil {
			response.Failure(c, 422, "Validation error", map[string][]string{"score": {"nilai wajib diisi"}})
			return
		}
		commands = append(commands, service.AssessmentCommand{StudentID: item.StudentID, GroupID: item.HalaqohGroupID, TeacherID: item.TeacherID, CategoryID: item.AssessmentCategoryID, Score: *item.Score, Note: item.Note, AssessedAt: item.AssessedAt})
	}
	rows, err := h.Assessments.CreateBulk(c.Request.Context(), actor(c), commands)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Penilaian Tahsin berhasil disimpan", rows, gin.H{})
}
func (h *Handlers) ListAssessments(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	kind := c.Query("type")
	if kind != "" && kind != "TAHSIN" && kind != "TAHFIDZ" && kind != "SIKAP" {
		response.Failure(c, 400, "Filter tidak valid", map[string][]string{"type": {"jenis penilaian tidak valid"}})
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
	rows, meta, err := h.Assessments.List(c.Request.Context(), actor(c), repository.AssessmentFilter{StudentID: studentID, GroupID: groupID, YearID: yearID, SemesterID: semesterID, Type: kind, Search: c.Query("search"), Page: page})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Data penilaian berhasil diambil", rows, meta)
}
func (h *Handlers) GetAssessment(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	row, err := h.Assessments.Get(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data penilaian berhasil diambil", row, gin.H{})
}
func (h *Handlers) UpdateAssessment(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.AssessmentRequest
	if !bindJSON(c, &req) {
		return
	}
	cmd, ok := assessmentCommand(req, c)
	if !ok {
		return
	}
	row, err := h.Assessments.Update(c.Request.Context(), actor(c), id, cmd)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Penilaian berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteAssessment(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Assessments.Delete(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func assessmentCommand(req dto.AssessmentRequest, c *gin.Context) (service.AssessmentCommand, bool) {
	if req.Score == nil {
		response.Failure(c, 422, "Validation error", map[string][]string{"score": {"nilai wajib diisi"}})
		return service.AssessmentCommand{}, false
	}
	return service.AssessmentCommand{StudentID: req.StudentID, GroupID: req.HalaqohGroupID, TeacherID: req.TeacherID, CategoryID: req.AssessmentCategoryID, Score: *req.Score, Note: req.Note, AssessedAt: req.AssessedAt}, true
}
func categoryCommand(req dto.CategoryRequest) service.CategoryCommand {
	return service.CategoryCommand{Code: req.Code, Name: req.Name, Type: req.Type, Description: req.Description, MaxScore: req.MaxScore, MinScore: req.MinScore, Sequence: req.Sequence, IsActive: req.IsActive}
}
