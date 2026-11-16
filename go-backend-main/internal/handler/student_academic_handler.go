package handler

import (
	"net/http"

	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) ListAttitudeAssessments(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	studentID, ok := queryUUID(c, "student_id")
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
	rows, meta, err := h.StudentAcademic.ListAttitudes(c.Request.Context(), actor(c), studentID, yearID, semesterID, c.Query("search"), page)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Penilaian sikap berhasil diambil", rows, meta)
}
func (h *Handlers) CreateAttitudeAssessment(c *gin.Context) {
	var req dto.AttitudeRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.StudentAcademic.SaveAttitude(c.Request.Context(), actor(c), attitudeCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Penilaian sikap berhasil disimpan", row, gin.H{})
}
func (h *Handlers) UpdateAttitudeAssessment(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.AttitudeRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.StudentAcademic.UpdateAttitude(c.Request.Context(), actor(c), id, attitudeCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Penilaian sikap berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteAttitudeAssessment(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.StudentAcademic.DeleteAttitude(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func (h *Handlers) ListTeacherNotes(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	studentID, ok := queryUUID(c, "student_id")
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
	rows, meta, err := h.StudentAcademic.ListTeacherNotes(c.Request.Context(), actor(c), studentID, yearID, semesterID, c.Query("search"), page)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Catatan guru berhasil diambil", rows, meta)
}
func (h *Handlers) CreateTeacherNote(c *gin.Context) {
	var req dto.TeacherNoteRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.StudentAcademic.CreateTeacherNote(c.Request.Context(), actor(c), service.TeacherNoteCommand{StudentID: req.StudentID, TeacherID: req.TeacherID, AcademicYearID: req.AcademicYearID, SemesterID: req.SemesterID, NoteType: req.NoteType, Content: req.Content})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Catatan guru berhasil dibuat", row, gin.H{})
}
func (h *Handlers) UpdateTeacherNote(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.TeacherNoteUpdateRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.StudentAcademic.UpdateTeacherNote(c.Request.Context(), actor(c), id, req.Content)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Catatan guru berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteTeacherNote(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.StudentAcademic.DeleteTeacherNote(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}

func attitudeCommand(req dto.AttitudeRequest) service.AttitudeCommand {
	return service.AttitudeCommand{StudentID: req.StudentID, TeacherID: req.TeacherID, AcademicYearID: req.AcademicYearID, SemesterID: req.SemesterID, AttendanceValue: req.AttendanceValue, DisciplineValue: req.DisciplineValue, AssignmentValue: req.AssignmentValue, Note: req.Note}
}
