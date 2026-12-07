package service

import (
	"context"
	"errors"
	"net/mail"
	"strings"
	"time"

	"github.com/google/uuid"
	"golang.org/x/crypto/bcrypt"
	"gorm.io/gorm"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
)

type UserService struct {
	repos *repository.Repositories
	tx    *repository.TransactionManager
}

func NewUserService(repos *repository.Repositories, tx *repository.TransactionManager) *UserService {
	return &UserService{repos: repos, tx: tx}
}

type TeacherProfileCommand struct{ NIP, FullName, Phone string }
type UserCommand struct {
	Username, Email, Password, FullName, Role string
	IsActive                                  *bool
	Teacher                                   *TeacherProfileCommand
}

func (s *UserService) Create(ctx context.Context, actor Actor, cmd UserCommand) (*SafeUser, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	cmd.normalize()
	if err := cmd.validate(true); err != nil {
        return nil, err
    }

    // Cek apakah role Admin atau Kepala Sekolah sudah ada
    if cmd.Role == models.RoleAdmin || cmd.Role == models.RoleKepala {
        count, err := s.repos.Users.CountByRole(ctx, cmd.Role)
        if err != nil {
            return nil, err
        }
        if count > 0 {
            return nil, ErrConflict
        }
    }

    hash, err := bcrypt.GenerateFromPassword([]byte(cmd.Password), bcrypt.DefaultCost)
	if err != nil {
		return nil, err
	}
	active := true
	if cmd.IsActive != nil {
		active = *cmd.IsActive
	}
	user := &models.User{Username: cmd.Username, Email: cmd.Email, PasswordHash: string(hash), FullName: cmd.FullName, Role: cmd.Role, IsActive: active}
	err = s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		if err := repos.Users.Create(ctx, user); err != nil {
			return persistenceError(err)
		}
		if cmd.Role == models.RoleGuru {
			profile := cmd.Teacher
			teacher := &models.Teacher{UserID: user.ID, NIP: profile.NIP, FullName: profile.FullName, Phone: profile.Phone, IsActive: active}
			if err := repos.Teachers.Create(ctx, teacher); err != nil {
				return persistenceError(err)
			}
		}
		return nil
	})
	if err != nil {
		return nil, err
	}
	safe := toSafeUser(user)
	return &safe, nil
}

func (s *UserService) Get(ctx context.Context, actor Actor, id uuid.UUID) (*SafeUser, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	user, err := s.repos.Users.FindByID(ctx, id)
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, ErrNotFound
	}
	if err != nil {
		return nil, err
	}
	safe := toSafeUser(user)
	return &safe, nil
}

func (s *UserService) List(ctx context.Context, actor Actor, page repository.PageRequest, search, role string) ([]SafeUser, repository.PageMeta, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, repository.PageMeta{}, err
	}
	users, meta, err := s.repos.Users.List(ctx, page, search, role)
	if err != nil {
		return nil, repository.PageMeta{}, err
	}
	rows := make([]SafeUser, 0, len(users))
	for i := range users {
		rows = append(rows, toSafeUser(&users[i]))
	}
	return rows, meta, nil
}

func (s *UserService) Update(ctx context.Context, actor Actor, id uuid.UUID, cmd UserCommand) (*SafeUser, error) {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return nil, err
	}
	cmd.normalize()
	if err := cmd.validate(false); err != nil {
		return nil, err
	}
	var updated *models.User
	err := s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		user, err := repos.Users.FindByID(ctx, id)
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return ErrNotFound
		}
		if err != nil {
			return err
		}
		newRole := cmd.Role
		if newRole == "" {
			newRole = user.Role
		}
		newActive := user.IsActive
		if cmd.IsActive != nil {
			newActive = *cmd.IsActive
		}
		oldRole, wasActive := user.Role, user.IsActive
		if user.Role == models.RoleAdmin && user.IsActive && (newRole != models.RoleAdmin || !newActive) {
			if actor.UserID == id {
				return ErrForbidden
			}
			if err := repos.Users.LockActiveAdmins(ctx); err != nil {
				return err
			}
			count, err := repos.Users.CountActiveAdmins(ctx)
			if err != nil {
				return err
			}
			if count <= 1 {
				return ErrConflict
			}
		}
		if newRole != models.RoleAdmin && newRole != models.RoleGuru && newRole != models.RoleKepala {
			return invalid("role", "role tidak valid")
		}
		if cmd.Username != "" {
			user.Username = cmd.Username
		}
		if cmd.Email != "" {
			user.Email = cmd.Email
		}
		if cmd.FullName != "" {
			user.FullName = cmd.FullName
		}
		user.Role, user.IsActive = newRole, newActive
		passwordChanged := cmd.Password != ""
		roleChanged := oldRole != newRole
		credentialsChanged := passwordChanged || roleChanged || wasActive != newActive
		if cmd.Password != "" {
			hash, err := bcrypt.GenerateFromPassword([]byte(cmd.Password), bcrypt.DefaultCost)
			if err != nil {
				return err
			}
			user.PasswordHash = string(hash)
		}
		if credentialsChanged {
			user.TokenVersion++
		}
		if err := repos.Users.Update(ctx, user); err != nil {
			return persistenceError(err)
		}
		if credentialsChanged {
			if err := repos.Users.RevokeRefreshTokens(ctx, id, time.Now().UTC()); err != nil {
				return err
			}
		}
		profile, profileErr := repos.Teachers.FindByUserID(ctx, id)
		profileExists := profileErr == nil
		if profileErr != nil && !errors.Is(profileErr, gorm.ErrRecordNotFound) {
			return profileErr
		}
		if newRole == models.RoleGuru {
			if !profileExists && cmd.Teacher == nil {
				return invalid("teacher", "profil guru wajib disediakan untuk role GURU")
			}
			if !profileExists {
				profile = &models.Teacher{UserID: id}
			}
			if cmd.Teacher != nil {
				profile.NIP, profile.FullName, profile.Phone = cmd.Teacher.NIP, cmd.Teacher.FullName, cmd.Teacher.Phone
			}
			if strings.TrimSpace(profile.FullName) == "" {
				profile.FullName = user.FullName
			}
			profile.IsActive = newActive
			if profileExists {
				err = repos.Teachers.Update(ctx, profile)
			} else {
				err = repos.Teachers.Create(ctx, profile)
			}
			if err != nil {
				return persistenceError(err)
			}
		} else if profileExists {
			profile.IsActive = false
			if err := repos.Teachers.Update(ctx, profile); err != nil {
				return persistenceError(err)
			}
		}
		updated = user
		return nil
	})
	if err != nil {
		return nil, err
	}
	safe := toSafeUser(updated)
	return &safe, nil
}

func (s *UserService) Deactivate(ctx context.Context, actor Actor, id uuid.UUID) error {
	if err := requireRole(actor, models.RoleAdmin); err != nil {
		return err
	}
	if id == actor.UserID {
		return ErrForbidden
	}
	return s.tx.WithinTransaction(ctx, func(repos *repository.Repositories) error {
		user, err := repos.Users.FindByID(ctx, id)
		if errors.Is(err, gorm.ErrRecordNotFound) {
			return ErrNotFound
		}
		if err != nil {
			return err
		}
		if user.Role == models.RoleAdmin && user.IsActive {
			if err := repos.Users.LockActiveAdmins(ctx); err != nil {
				return err
			}
			count, err := repos.Users.CountActiveAdmins(ctx)
			if err != nil {
				return err
			}
			if count <= 1 {
				return ErrConflict
			}
		}
		user.IsActive = false
		user.TokenVersion++
		if err := repos.Users.Update(ctx, user); err != nil {
			return persistenceError(err)
		}
		if teacher, err := repos.Teachers.FindByUserID(ctx, id); err == nil {
			teacher.IsActive = false
			if err := repos.Teachers.Update(ctx, teacher); err != nil {
				return persistenceError(err)
			}
		} else if !errors.Is(err, gorm.ErrRecordNotFound) {
			return err
		}
		return repos.Users.RevokeRefreshTokens(ctx, id, time.Now().UTC())
	})
}

func (c *UserCommand) normalize() {
	c.Username = strings.TrimSpace(c.Username)
	c.Email = strings.ToLower(strings.TrimSpace(c.Email))
	c.FullName = strings.TrimSpace(c.FullName)
	c.Role = strings.ToUpper(strings.TrimSpace(c.Role))
	if c.Teacher != nil {
		c.Teacher.NIP = strings.TrimSpace(c.Teacher.NIP)
		c.Teacher.FullName = strings.TrimSpace(c.Teacher.FullName)
		c.Teacher.Phone = strings.TrimSpace(c.Teacher.Phone)
	}
}
func (c UserCommand) validate(create bool) error {
	if create && c.Username == "" {
		return invalid("username", "username wajib diisi")
	}
	if create && c.Email == "" {
		return invalid("email", "email wajib diisi")
	}
	if c.Email != "" {
		address, err := mail.ParseAddress(c.Email)
		if err != nil || address.Address != c.Email {
			return invalid("email", "format email tidak valid")
		}
	}
	if c.Password != "" && (len(c.Password) < 8 || len(c.Password) > 72) {
		return invalid("password", "password harus 8 sampai 72 byte")
	}
	if create && c.Password == "" {
		return invalid("password", "password wajib diisi")
	}
	if c.FullName == "" && create {
		return invalid("full_name", "nama lengkap wajib diisi")
	}
	if c.Role != "" && c.Role != models.RoleAdmin && c.Role != models.RoleGuru && c.Role != models.RoleKepala {
		return invalid("role", "role tidak valid")
	}
	if c.Role == models.RoleGuru && c.Teacher == nil && create {
		return invalid("teacher", "profil guru wajib disediakan untuk role GURU")
	}
	if c.Teacher != nil && c.Teacher.FullName == "" {
		return invalid("teacher.full_name", "nama guru wajib diisi")
	}
	return nil
}