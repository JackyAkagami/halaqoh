package middleware

import (
	"net/http"
	"strconv"
	"sync"
	"time"

	"github.com/gin-gonic/gin"
)

type attemptWindow struct {
	started time.Time
	count   int
}
type LoginRateLimiter struct {
	mu       sync.Mutex
	attempts map[string]attemptWindow
	limit    int
	window   time.Duration
}

func NewLoginRateLimiter(limit int, window time.Duration) *LoginRateLimiter {
	if limit < 1 {
		limit = 5
	}
	if window <= 0 {
		window = time.Minute
	}
	return &LoginRateLimiter{attempts: make(map[string]attemptWindow), limit: limit, window: window}
}

func (l *LoginRateLimiter) Middleware() gin.HandlerFunc {
	return func(c *gin.Context) {
		key := c.RemoteIP()
		now := time.Now()
		l.mu.Lock()
		entry, exists := l.attempts[key]
		if !exists || now.Sub(entry.started) >= l.window {
			entry = attemptWindow{started: now}
		}
		if entry.count >= l.limit {
			retryAfter := int(l.window.Seconds() - now.Sub(entry.started).Seconds())
			if retryAfter < 1 {
				retryAfter = 1
			}
			l.mu.Unlock()
			c.Header("Retry-After", strconv.Itoa(retryAfter))
			c.AbortWithStatusJSON(http.StatusTooManyRequests, gin.H{"success": false, "message": "Terlalu banyak percobaan login", "data": nil, "meta": gin.H{}, "errors": gin.H{}})
			return
		}
		entry.count++
		l.attempts[key] = entry
		if len(l.attempts) > 10000 {
			for ip, old := range l.attempts {
				if now.Sub(old.started) >= l.window {
					delete(l.attempts, ip)
				}
			}
		}
		l.mu.Unlock()
		c.Next()
		if c.Writer.Status() < http.StatusBadRequest {
			l.mu.Lock()
			delete(l.attempts, key)
			l.mu.Unlock()
		}
	}
}
