package handler

import (
	"net/http"

	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/dto"
	"halaqoh-api/internal/service"
	"halaqoh-api/pkg/response"
)

func (h *Handlers) ListUsers(c *gin.Context) {
	page, ok := pageQuery(c)
	if !ok {
		return
	}
	users, meta, err := h.Users.List(c.Request.Context(), actor(c), page, c.Query("search"), c.Query("role"))
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Data pengguna berhasil diambil", users, meta)
}
func (h *Handlers) CreateUser(c *gin.Context) {
	var req dto.UserRequest
	if !bindJSON(c, &req) {
		return
	}
	var teacher *service.TeacherProfileCommand
	if req.Teacher != nil {
		teacher = &service.TeacherProfileCommand{NIP: req.Teacher.NIP, FullName: req.Teacher.FullName, Phone: req.Teacher.Phone}
	}
	user, err := h.Users.Create(c.Request.Context(), actor(c), service.UserCommand{Username: req.Username, Email: req.Email, Password: req.Password, FullName: req.FullName, Role: req.Role, IsActive: req.IsActive, Teacher: teacher})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusCreated, "Pengguna berhasil dibuat", user, gin.H{})
}
func (h *Handlers) GetUser(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	user, err := h.Users.Get(c.Request.Context(), actor(c), id)
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Data pengguna berhasil diambil", user, gin.H{})
}
func (h *Handlers) UpdateUser(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	var req dto.UserRequest
	if !bindJSON(c, &req) {
		return
	}
	var teacher *service.TeacherProfileCommand
	if req.Teacher != nil {
		teacher = &service.TeacherProfileCommand{NIP: req.Teacher.NIP, FullName: req.Teacher.FullName, Phone: req.Teacher.Phone}
	}
	user, err := h.Users.Update(c.Request.Context(), actor(c), id, service.UserCommand{Username: req.Username, Email: req.Email, Password: req.Password, FullName: req.FullName, Role: req.Role, IsActive: req.IsActive, Teacher: teacher})
	if err != nil {
		writeServiceError(c, err)
		return
	}
	response.Success(c, http.StatusOK, "Pengguna berhasil diperbarui", user, gin.H{})
}
func (h *Handlers) DeleteUser(c *gin.Context) {
	id, ok := pathUUID(c, "id")
	if !ok {
		return
	}
	if err := h.Users.Deactivate(c.Request.Context(), actor(c), id); err != nil {
		writeServiceError(c, err)
		return
	}
	c.Status(http.StatusNoContent)
}
