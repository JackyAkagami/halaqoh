package handler

import (
	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/middleware"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

type Handlers struct {
	Auth            *service.AuthService
	Users           *service.UserService
	Students        *service.StudentService
	Teachers        *service.TeacherService
	Academic        *service.AcademicService
	Halaqoh         *service.HalaqohService
	Attendance      *service.AttendanceService
	Iqra            *service.IqraService
	Assessments     *service.AssessmentService
	Tahfidz         *service.TahfidzService
	StudentAcademic *service.StudentAcademicService
	Reports         *service.ReportService
}

func New(services Handlers) *Handlers { return &services }

func (h *Handlers) Login(c *gin.Context) {
	var req dto.LoginRequest
	if !bindJSON(c, &req) {
		return
	}
	result, err := h.Auth.Login(c.Request.Context(), req.Username, req.Password)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Login berhasil", result, gin.H{})
}

func (h *Handlers) Refresh(c *gin.Context) {
	var req dto.RefreshRequest
	if !bindJSON(c, &req) {
		return
	}
	result, err := h.Auth.Refresh(c.Request.Context(), req.RefreshToken)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Token berhasil diperbarui", result, gin.H{})
}

func (h *Handlers) Logout(c *gin.Context) {
	var req dto.LogoutRequest
	if c.Request.ContentLength > 0 && !bindJSON(c, &req) {
		return
	}
	principal, ok := middleware.PrincipalFromContext(c.Request.Context())
	if !ok {
		response.Failure(c, 401, "Autentikasi diperlukan", nil)
		return
	}
	if err := h.Auth.Logout(c.Request.Context(), principal, req.RefreshToken); err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Logout berhasil", gin.H{}, gin.H{})
}

func (h *Handlers) Me(c *gin.Context) {
	principal, ok := middleware.PrincipalFromContext(c.Request.Context())
	if !ok {
		response.Failure(c, 401, "Autentikasi diperlukan", nil)
		return
	}
	user, err := h.Auth.Me(c.Request.Context(), principal)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, 200, "Data pengguna berhasil diambil", user, gin.H{})
}
