package handler

import (
	"net/http"

	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/repository"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) CreateAttendance(c *gin.Context) {
	var req dto.AttendanceRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Attendance.Create(c.Request.Context(), actor(c), attendanceCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Absensi berhasil dicatat", row, gin.H{})
}
func (h *Handlers) CreateAttendanceBulk(c *gin.Context) {
	var req dto.AttendanceBulkRequest
	if !bindJSON(c, &req) {
		return
	}
	commands := make([]service.AttendanceCommand, 0, len(req.Items))
	for _, item := range req.Items {
		commands = append(commands, attendanceCommand(item))
	}
	rows, err := h.Attendance.CreateBulk(c.Request.Context(), actor(c), commands)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 201, "Absensi berhasil dicatat", rows, gin.H{})
}
func (h *Handlers) ListAttendance(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	filter, ok := attendanceFilter(c, page)
	if !ok {
		return
	}
	rows, meta, err := h.Attendance.List(c.Request.Context(), actor(c), filter)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data absensi berhasil diambil", rows, meta)
}
func (h *Handlers) GetAttendance(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	row, err := h.Attendance.Get(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data absensi berhasil diambil", row, gin.H{})
}
func (h *Handlers) UpdateAttendance(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.AttendanceRequest
	if !bindJSON(c, &req) {
		return
	}
	row, err := h.Attendance.Update(c.Request.Context(), actor(c), id, attendanceCommand(req))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Absensi berhasil diperbarui", row, gin.H{})
}
func (h *Handlers) DeleteAttendance(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Attendance.Delete(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}
func (h *Handlers) AttendanceSummary(c *gin.Context) {
	filter, ok := attendanceFilter(c, repository.PageRequest{})
	if !ok {
		return
	}
	result, err := h.Attendance.Summary(c.Request.Context(), actor(c), filter)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Rekap absensi berhasil diambil", result, gin.H{})
}
func attendanceCommand(req dto.AttendanceRequest) service.AttendanceCommand {
	return service.AttendanceCommand{StudentID: req.StudentID, GroupID: req.HalaqohGroupID, TeacherID: req.TeacherID, AttendanceDate: req.AttendanceDate, Status: req.Status, Note: req.Note}
}
func attendanceFilter(c *gin.Context, page repository.PageRequest) (repository.AttendanceFilter, bool) {
	studentID, ok := queryUUID(c, "student_id")
	if !ok {
		return repository.AttendanceFilter{}, false
	}
	groupID, ok := queryUUID(c, "halaqoh_id")
	if !ok {
		return repository.AttendanceFilter{}, false
	}
	classID, ok := queryUUID(c, "class_id")
	if !ok {
		return repository.AttendanceFilter{}, false
	}
	semesterID, ok := queryUUID(c, "semester_id")
	if !ok {
		return repository.AttendanceFilter{}, false
	}
	start, ok := parseDateQuery(c, "start_date")
	if !ok {
		return repository.AttendanceFilter{}, false
	}
	end, ok := parseDateQuery(c, "end_date")
	if !ok {
		return repository.AttendanceFilter{}, false
	}
	if start != nil && end != nil && end.Before(*start) {
		response.Failure(c, 400, "Rentang tanggal tidak valid", map[string][]string{"end_date": {"harus sama atau setelah start_date"}})
		return repository.AttendanceFilter{}, false
	}
	status := c.Query("status")
	if status != "" && status != "HADIR" && status != "SAKIT" && status != "IZIN" && status != "TANPA_KETERANGAN" {
		response.Failure(c, 400, "Filter tidak valid", map[string][]string{"status": {"status absensi tidak valid"}})
		return repository.AttendanceFilter{}, false
	}
	return repository.AttendanceFilter{StudentID: studentID, GroupID: groupID, ClassID: classID, SemesterID: semesterID, StartDate: start, EndDate: end, Status: status, Search: c.Query("search"), Page: page}, true
}
