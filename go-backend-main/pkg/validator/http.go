package validator

import "github.com/gin-gonic/gin"

// BindJSON uses Gin's configured go-playground validator and returns field
// violations to the handler for consistent API error formatting.
func BindJSON(c *gin.Context, dst any) error { return c.ShouldBindJSON(dst) }
