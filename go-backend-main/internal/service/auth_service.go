package service

import (
	"context"
	"crypto/rand"
	"crypto/sha256"
	"encoding/base64"
	"encoding/hex"
	"errors"
	"strings"
	"time"

	"github.com/google/uuid"
	"golang.org/x/crypto/bcrypt"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
	token "halaqoh-api/pkg/jwt"
)

type AuthService struct {
	repos           *repository.Repositories
	tx              *repository.TransactionManager
	tokens          *token.Manager
	refreshLifetime time.Duration
}

func NewAuthService(repos *repository.Repositories, tx *repository.TransactionManager, tokens *token.Manager, refreshLifetime time.Duration) (*AuthService, error) {
	if tokens == nil {
		return nil, errors.New("JWT manager is required")
	}
	if refreshLifetime <= 0 {
		return nil, errors.New("refresh token lifetime must be positive")
	}
	return &AuthService{repos: repos, tx: tx, tokens: tokens, refreshLifetime: refreshLifetime}, nil
}

type LoginResult struct {
	AccessToken  string    `json:"access_token"`
	RefreshToken string    `json:"refresh_token"`
	TokenType    string    `json:"token_type"`
	ExpiresAt    time.Time `json:"expires_at"`
	User         SafeUser  `json:"user"`
}

type SafeUser struct {
	ID       uuid.UUID `json:"id"`
	Username string    `json:"username"`
	Email    string    `json:"email"`
	FullName string    `json:"full_name"`
	Role     string    `json:"role"`
	IsActive bool      `json:"is_active"`
}

func (s *AuthService) Login(ctx context.Context, username, password string) (*LoginResult, error) {
	username = strings.TrimSpace(username)
	user, err := s.repos.Users.FindByUsername(ctx, username)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		// Fallback: Jika tidak ditemukan via username, coba cari berdasarkan email
		var emailErr error
		user, emailErr = s.repos.Users.FindByEmail(ctx, strings.ToLower(username))
		if emailErr != nil {
			return nil, ErrUnauthorized
		}
	} else if err != nil {
		return nil, err
	}
	if !user.IsActive || bcrypt.CompareHashAndPassword([]byte(user.PasswordHash), []byte(password)) != nil {
		return nil, ErrUnauthorized
	}
	principal, err := s.ResolvePrincipal(ctx, user.ID)
	if err != nil {
		return nil, ErrUnauthorized
	}
	access, expires, err := s.tokens.SignAccess(principal)
	if err != nil {
		return nil, err
	}
	refreshRaw, refreshHash, err := newRefreshToken()
	if err != nil {
		return nil, err
	}
	refresh := &models.UserRefreshToken{UserID: user.ID, TokenHash: refreshHash, ExpiresAt: time.Now().UTC().Add(s.refreshLifetime)}
	if err := s.repos.Users.CreateRefreshToken(ctx, refresh); err != nil {
		return nil, persistenceError(err)
	}
	return &LoginResult{AccessToken: access, RefreshToken: refreshRaw, TokenType: "Bearer", ExpiresAt: expires, User: toSafeUser(user)}, nil
}

func (s *AuthService) Refresh(ctx context.Context, refreshRaw string) (*LoginResult, error) {
	if len(refreshRaw) < 32 {
		return nil, ErrUnauthorized
	}
	hash := hashRefreshToken(refreshRaw)
	newRaw, newHash, err := newRefreshToken()
	if err != nil {
		return nil, err
	}
	var principal token.Principal
	var user *models.User
	err = s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		old, err := repos.Users.FindRefreshTokenForUpdate(ctx, hash)
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return ErrUnauthorized
		}
		if err != nil {
			return err
		}
		now := time.Now().UTC()
		if old.RevokedAt != nil || !old.ExpiresAt.After(now) {
			return ErrUnauthorized
		}
		user, err = repos.Users.FindByID(ctx, old.UserID)
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return ErrUnauthorized
		}
		if err != nil {
			return err
		}
		if !user.IsActive {
			return ErrUnauthorized
		}
		principal, err = resolvePrincipalWithRepositories(ctx, repos, user)
		if err != nil {
			return ErrUnauthorized
		}
		old.RevokedAt = &now
		if err := repos.Users.UpdateRefreshToken(ctx, old); err != nil {
			return err
		}
		next := &models.UserRefreshToken{UserID: user.ID, TokenHash: newHash, ExpiresAt: now.Add(s.refreshLifetime)}
		return persistenceError(repos.Users.CreateRefreshToken(ctx, next))
	})
	if err != nil {
		return nil, err
	}
	access, expires, err := s.tokens.SignAccess(principal)
	if err != nil {
		return nil, err
	}
	return &LoginResult{AccessToken: access, RefreshToken: newRaw, TokenType: "Bearer", ExpiresAt: expires, User: toSafeUser(user)}, nil
}

func (s *AuthService) Logout(ctx context.Context, principal token.Principal, refreshRaw string) error {
	if principal.UserID == uuid.Nil {
		return ErrUnauthorized
	}
	err := s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		if refreshRaw != "" {
			refresh, err := repos.Users.FindRefreshTokenForUpdate(ctx, hashRefreshToken(refreshRaw))
			if errors.Is(err, gorm.ErrRecordNotFound) {
				return nil
			}
			if err != nil {
				return err
			}
			if refresh.UserID != principal.UserID {
				return ErrForbidden
			}
		}
		user, err := repos.Users.FindByID(ctx, principal.UserID)
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return ErrUnauthorized
		}
		if err != nil {
			return err
		}
		user.TokenVersion++
		if err := repos.Users.Update(ctx, user); err != nil {
			return persistenceError(err)
		}
		return repos.Users.RevokeRefreshTokens(ctx, principal.UserID, time.Now().UTC())
	})
	return persistenceError(err)
}

func (s *AuthService) Me(ctx context.Context, principal token.Principal) (*SafeUser, error) {
	user, err := s.repos.Users.FindByID(ctx, principal.UserID)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrUnauthorized
	}
	if err != nil {
		return nil, err
	}
	if !user.IsActive {
		return nil, ErrUnauthorized
	}
	return ptrSafeUser(user), nil
}

// ResolvePrincipal reloads role and teacher status from PostgreSQL on every
// authenticated request, so role changes/deactivation take effect immediately.
func (s *AuthService) ResolvePrincipal(ctx context.Context, userID uuid.UUID) (token.Principal, error) {
	user, err := s.repos.Users.FindByID(ctx, userID)
	if err != nil {
		return token.Principal{}, err
	}
	return resolvePrincipalWithRepositories(ctx, s.repos, user)
}

func resolvePrincipalWithRepositories(ctx context.Context, repos *repository.Repositories, user *models.User) (token.Principal, error) {
	if user == nil || !user.IsActive {
		return token.Principal{}, ErrUnauthorized
	}
	principal := token.Principal{UserID: user.ID, Role: user.Role, TokenVersion: user.TokenVersion}
	switch user.Role {
	case models.RoleAdmin, models.RoleKepala:
	case models.RoleGuru:
		teacher, err := repos.Teachers.FindByUserID(ctx, user.ID)
		if err != nil {
			return token.Principal{}, ErrUnauthorized
		}
		if !teacher.IsActive {
			return token.Principal{}, ErrUnauthorized
		}
		principal.TeacherID = &teacher.ID
	default:
		return token.Principal{}, ErrUnauthorized
	}
	return principal, nil
}

func newRefreshToken() (string, string, error) {
	buffer := make([]byte, 32)
	if _, err := rand.Read(buffer); err != nil {
		return "", "", err
	}
	raw := base64.RawURLEncoding.EncodeToString(buffer)
	return raw, hashRefreshToken(raw), nil
}

func hashRefreshToken(raw string) string {
	sum := sha256.Sum256([]byte(raw))
	return hex.EncodeToString(sum[:])
}

func toSafeUser(user *models.User) SafeUser {
	return SafeUser{ID: user.ID, Username: user.Username, Email: user.Email, FullName: user.FullName, Role: user.Role, IsActive: user.IsActive}
}
func ptrSafeUser(user *models.User) *SafeUser { safe := toSafeUser(user); return &safe }
