package handler

import (
	"net/http"

	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) ListTahfidzMaterials(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	rows, meta, err := h.Tahfidz.ListMaterials(c.Request.Context(), actor(c), c.Query("search"), page)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Materi Tahfidz berhasil diambil", rows, meta)
}
func (h *Handlers) CreateTahfidzMaterial(c *gin.Context) {
	var req dto.TahfidzMaterialRequest
	if !bindJSON(c, &req) {
		return
	}
	material := tahfidzMaterial(req)
	if err := h.Tahfidz.CreateMaterial(c.Request.Context(), actor(c), material); err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Materi Tahfidz berhasil dibuat", material, gin.H{})
}
func (h *Handlers) UpdateTahfidzMaterial(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.TahfidzMaterialRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Tahfidz.UpdateMaterial(c.Request.Context(), actor(c), id, tahfidzMaterial(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Materi Tahfidz berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteTahfidzMaterial(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Tahfidz.DeactivateMaterial(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func (h *Handlers) CreateTahfidzAssessment(c *gin.Context) {
	var req dto.TahfidzAssessmentRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Tahfidz.Create(c.Request.Context(), actor(c), tahfidzCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Penilaian Tahfidz berhasil disimpan", row, gin.H{})
}
func (h *Handlers) CreateTahfidzBulk(c *gin.Context) {
	var req dto.TahfidzBulkRequest
	if !bindJSON(c, &req) {
		return
	}
	commands := make([]service.TahfidzCommand, 0, len(req.Items))
	for _, item := range req.Items {
		commands = append(commands, tahfidzCommand(item))
	}
	rows, err := h.Tahfidz.CreateBulk(c.Request.Context(), actor(c), commands)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Penilaian Tahfidz berhasil disimpan", rows, gin.H{})
}
func (h *Handlers) ListTahfidzAssessments(c *gin.Context) {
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
	rows, meta, err := h.Tahfidz.List(c.Request.Context(), actor(c), repository.AssessmentFilter{StudentID: studentID, GroupID: groupID, YearID: yearID, SemesterID: semesterID, Search: c.Query("search"), Page: page})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data penilaian Tahfidz berhasil diambil", rows, meta)
}
func (h *Handlers) UpdateTahfidzAssessment(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.TahfidzAssessmentRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Tahfidz.Update(c.Request.Context(), actor(c), id, tahfidzCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Penilaian Tahfidz berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteTahfidzAssessment(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Tahfidz.Delete(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func tahfidzCommand(req dto.TahfidzAssessmentRequest) service.TahfidzCommand {
	return service.TahfidzCommand{StudentID: req.StudentID, GroupID: req.HalaqohGroupID, TeacherID: req.TeacherID, MaterialID: req.TahfidzMaterialID, Score: req.Score, Status: req.Status, Note: req.Note, AssessedAt: req.AssessedAt}
}
func tahfidzMaterial(req dto.TahfidzMaterialRequest) *models.TahfidzMaterial {
	return &models.TahfidzMaterial{Code: req.Code, Name: req.Name, Sequence: req.Sequence, SurahNumber: req.SurahNumber, AyatStart: req.AyatStart, AyatEnd: req.AyatEnd, IsActive: true}
}
