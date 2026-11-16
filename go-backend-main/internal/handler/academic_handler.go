package handler

import (
	"net/http"
	"time"

	"github.com/gin-gonic/gin"
	"github.com/google/uuid"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) ListAcademicYears(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	rows, meta, err := h.Academic.ListYears(c.Request.Context(), actor(c), c.Query("search"), page)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data tahun pelajaran berhasil diambil", rows, meta)
}
func (h *Handlers) CreateAcademicYear(c *gin.Context) {
	var req dto.AcademicYearRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Academic.CreateYear(c.Request.Context(), actor(c), service.AcademicYearCommand{Name: req.Name, StartYear: req.StartYear, EndYear: req.EndYear, IsActive: req.IsActive})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Tahun pelajaran berhasil dibuat", row, gin.H{})
}
func (h *Handlers) GetAcademicYear(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	row, err := h.Academic.GetYear(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data tahun pelajaran berhasil diambil", row, gin.H{})
}
func (h *Handlers) UpdateAcademicYear(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.AcademicYearRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Academic.UpdateYear(c.Request.Context(), actor(c), id, service.AcademicYearCommand{Name: req.Name, StartYear: req.StartYear, EndYear: req.EndYear, IsActive: req.IsActive})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Tahun pelajaran berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteAcademicYear(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Academic.DeleteYear(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func (h *Handlers) ListSemesters(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	yearID, ok := queryUUID(c, "academic_year_id")
	if !ok {
		return
	}
	rows, meta, err := h.Academic.ListSemesters(c.Request.Context(), actor(c), yearID, c.Query("search"), page)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data semester berhasil diambil", rows, meta)
}
func (h *Handlers) CreateSemester(c *gin.Context) {
	var req dto.SemesterRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Academic.CreateSemester(c.Request.Context(), actor(c), semesterCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Semester berhasil dibuat", row, gin.H{})
}
func (h *Handlers) GetSemester(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	row, err := h.Academic.GetSemester(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data semester berhasil diambil", row, gin.H{})
}
func (h *Handlers) UpdateSemester(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.SemesterRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Academic.UpdateSemester(c.Request.Context(), actor(c), id, semesterCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Semester berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteSemester(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Academic.DeleteSemester(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func (h *Handlers) ListClasses(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	yearID, ok := queryUUID(c, "academic_year_id")
	if !ok {
		return
	}
	rows, meta, err := h.Academic.ListClasses(c.Request.Context(), actor(c), yearID, c.Query("search"), page)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data kelas berhasil diambil", rows, meta)
}
func (h *Handlers) CreateClass(c *gin.Context) {
	var req dto.ClassRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Academic.CreateClass(c.Request.Context(), actor(c), classCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Kelas berhasil dibuat", row, gin.H{})
}
func (h *Handlers) GetClass(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	row, err := h.Academic.GetClass(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data kelas berhasil diambil", row, gin.H{})
}
func (h *Handlers) UpdateClass(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.ClassRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Academic.UpdateClass(c.Request.Context(), actor(c), id, classCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Kelas berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteClass(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Academic.DeleteClass(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func (h *Handlers) AssignStudentClass(c *gin.Context) {
	studentID, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.ClassEnrollmentRequest
	if !bindJSON(c, &req) {
		return
	}
	classID, _ := uuid.Parse(req.ClassID)
	yearID, _ := uuid.Parse(req.AcademicYearID)
	var start time.Time
	if req.StartDate != "" {
		start, _ = time.Parse("2006-01-02", req.StartDate)
	}
	row, err := h.Academic.AssignStudentClass(c.Request.Context(), actor(c), studentID, classID, yearID, start)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Siswa berhasil ditempatkan di kelas", row, gin.H{})
}

func semesterCommand(req dto.SemesterRequest) service.SemesterCommand {
	return service.SemesterCommand{AcademicYearID: req.AcademicYearID, Name: req.Name, Code: req.Code, StartDate: req.StartDate, EndDate: req.EndDate}
}
func classCommand(req dto.ClassRequest) service.ClassCommand {
	return service.ClassCommand{Name: req.Name, Level: req.Level, AcademicYearID: req.AcademicYearID, HomeroomTeacherID: req.HomeroomTeacherID}
}
