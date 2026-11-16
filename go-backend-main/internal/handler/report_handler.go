package handler

import (
	"github.com/gin-gonic/gin"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) GenerateSemesterReport(c *gin.Context) {
	studentID, ok := pathUUID(c, "studentId")
	if !ok {
		return
	}
	semesterID, ok := pathUUID(c, "semesterId")
	if !ok {
		return
	}
	report, err := h.Reports.GenerateForSemester(c.Request.Context(), actor(c), studentID, semesterID)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Rapor siswa berhasil dibuat", report, gin.H{})
}

func (h *Handlers) GenerateCurrentReport(c *gin.Context) {
	studentID, ok := pathUUID(c, "studentId")
	if !ok {
		return
	}
	report, err := h.Reports.GenerateCurrent(c.Request.Context(), actor(c), studentID)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Rapor tahun pelajaran aktif berhasil dibuat", report, gin.H{})
}

func (h *Handlers) GenerateAcademicYearReport(c *gin.Context) {
	studentID, ok := pathUUID(c, "studentId")
	if !ok {
		return
	}
	yearID, ok := pathUUID(c, "academicYearId")
	if !ok {
		return
	}
	report, err := h.Reports.GenerateForAcademicYear(c.Request.Context(), actor(c), studentID, yearID)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Rapor tahun pelajaran berhasil dibuat", report, gin.H{})
}
