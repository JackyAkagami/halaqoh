package response

import "github.com/gin-gonic/gin"

type Envelope struct {
	Success bool   `json:"success"`
	Message string `json:"message"`
	Data    any    `json:"data"`
	Meta    any    `json:"meta"`
	Errors  any    `json:"errors"`
}

func Success(c *gin.Context, status int, message string, data any, meta any) {
	c.JSON(status, Envelope{Success: true, Message: message, Data: data, Meta: meta})
}

func Failure(c *gin.Context, status int, message string, fieldErrors any) {
	if fieldErrors == nil {
		fieldErrors = gin.H{}
	}
	c.JSON(status, Envelope{Success: false, Message: message, Errors: fieldErrors})
}
