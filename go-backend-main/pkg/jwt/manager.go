package jwt

import (
	"errors"
	"time"

	"github.com/golang-jwt/jwt/v5"
	"github.com/google/uuid"
)

var ErrInvalidToken = errors.New("invalid access token")

type Principal struct {
	UserID       uuid.UUID
	Role         string
	TeacherID    *uuid.UUID
	TokenVersion uint64
}

type Claims struct {
	Role         string `json:"role"`
	TokenType    string `json:"token_type"`
	TeacherID    string `json:"teacher_id,omitempty"`
	TokenVersion uint64 `json:"token_version"`
	jwt.RegisteredClaims
}

func (c Claims) Principal() (Principal, error) {
	userID, err := uuid.Parse(c.Subject)
	if err != nil {
		return Principal{}, ErrInvalidToken
	}
	p := Principal{UserID: userID, Role: c.Role, TokenVersion: c.TokenVersion}
	if c.TeacherID != "" {
		teacherID, err := uuid.Parse(c.TeacherID)
		if err != nil {
			return Principal{}, ErrInvalidToken
		}
		p.TeacherID = &teacherID
	}
	return p, nil
}

type Manager struct {
	secret         []byte
	issuer         string
	accessLifetime time.Duration
}

func NewManager(secret, issuer string, accessLifetime time.Duration) (*Manager, error) {
	if len(secret) < 32 {
		return nil, errors.New("JWT secret must contain at least 32 bytes")
	}
	if issuer == "" {
		return nil, errors.New("JWT issuer is required")
	}
	if accessLifetime <= 0 {
		return nil, errors.New("JWT access lifetime must be positive")
	}
	return &Manager{secret: []byte(secret), issuer: issuer, accessLifetime: accessLifetime}, nil
}

func (m *Manager) SignAccess(principal Principal) (string, time.Time, error) {
	now := time.Now().UTC()
	expires := now.Add(m.accessLifetime)
	teacherID := ""
	if principal.TeacherID != nil {
		teacherID = principal.TeacherID.String()
	}
	claims := Claims{
		Role: principal.Role, TokenType: "access", TeacherID: teacherID, TokenVersion: principal.TokenVersion,
		RegisteredClaims: jwt.RegisteredClaims{
			Issuer: m.issuer, Subject: principal.UserID.String(),
			ID: uuid.NewString(), IssuedAt: jwt.NewNumericDate(now), ExpiresAt: jwt.NewNumericDate(expires),
		},
	}
	token := jwt.NewWithClaims(jwt.SigningMethodHS256, claims)
	signed, err := token.SignedString(m.secret)
	return signed, expires, err
}

func (m *Manager) ParseAccess(raw string) (Claims, error) {
	claims := &Claims{}
	token, err := jwt.ParseWithClaims(raw, claims, func(token *jwt.Token) (any, error) {
		if token.Method != jwt.SigningMethodHS256 {
			return nil, ErrInvalidToken
		}
		return m.secret, nil
	}, jwt.WithValidMethods([]string{jwt.SigningMethodHS256.Alg()}), jwt.WithIssuer(m.issuer))
	if err != nil || token == nil || !token.Valid || claims.TokenType != "access" || claims.Role == "" || claims.Subject == "" || claims.ID == "" || claims.ExpiresAt == nil {
		return Claims{}, ErrInvalidToken
	}
	if _, err := claims.Principal(); err != nil {
		return Claims{}, ErrInvalidToken
	}
	return *claims, nil
}
