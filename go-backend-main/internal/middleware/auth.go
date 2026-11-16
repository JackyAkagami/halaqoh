package middleware

import (
	"context"
	"net/http"
	"strings"

	"github.com/gin-gonic/gin"
	"github.com/google/uuid"
	"halaqoh-api/pkg/jwt"
)

type PrincipalResolver interface {
	ResolvePrincipal(context.Context, uuid.UUID) (jwt.Principal, error)
}

type contextKey uint8

const principalContextKey contextKey = 1

func Authenticate(tokens *jwt.Manager, resolver PrincipalResolver) gin.HandlerFunc {
	return func(c *gin.Context) {
		if tokens == nil || resolver == nil {
			abort(c, http.StatusInternalServerError, "Authentication belum dikonfigurasi")
			return
		}
		header := strings.TrimSpace(c.GetHeader("Authorization"))
		parts := strings.SplitN(header, " ", 2)
		if len(parts) != 2 || !strings.EqualFold(parts[0], "Bearer") || strings.TrimSpace(parts[1]) == "" {
			abort(c, http.StatusUnauthorized, "Autentikasi diperlukan")
			return
		}
		claims, err := tokens.ParseAccess(strings.TrimSpace(parts[1]))
		if err != nil {
			abort(c, http.StatusUnauthorized, "Token tidak valid atau kedaluwarsa")
			return
		}
		parsed, err := claims.Principal()
		if err != nil {
			abort(c, http.StatusUnauthorized, "Token tidak valid atau kedaluwarsa")
			return
		}
		principal, err := resolver.ResolvePrincipal(c.Request.Context(), parsed.UserID)
		if err != nil {
			abort(c, http.StatusUnauthorized, "Sesi tidak valid")
			return
		}
		if principal.Role != parsed.Role || principal.TokenVersion != parsed.TokenVersion || !sameTeacher(principal.TeacherID, parsed.TeacherID) {
			abort(c, http.StatusUnauthorized, "Sesi tidak valid")
			return
		}
		c.Request = c.Request.WithContext(context.WithValue(c.Request.Context(), principalContextKey, principal))
		c.Next()
	}
}

func sameTeacher(current, claim *uuid.UUID) bool {
	if current == nil {
		return claim == nil
	}
	return claim != nil && *current == *claim
}

func RequireRoles(roles ...string) gin.HandlerFunc {
	allowed := make(map[string]struct{}, len(roles))
	for _, role := range roles {
		allowed[role] = struct{}{}
	}
	return func(c *gin.Context) {
		principal, ok := PrincipalFromContext(c.Request.Context())
		if !ok {
			abort(c, http.StatusUnauthorized, "Autentikasi diperlukan")
			return
		}
		if _, ok := allowed[principal.Role]; !ok {
			abort(c, http.StatusForbidden, "Akses ditolak")
			return
		}
		c.Next()
	}
}

func PrincipalFromContext(ctx context.Context) (jwt.Principal, bool) {
	p, ok := ctx.Value(principalContextKey).(jwt.Principal)
	return p, ok
}

func abort(c *gin.Context, status int, message string) {
	c.AbortWithStatusJSON(status, gin.H{"success": false, "message": message, "data": nil, "meta": gin.H{}, "errors": gin.H{}})
}
