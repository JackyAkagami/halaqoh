package service

import (
	"context"
	"fmt"

	"github.com/google/uuid"
	"halaqoh-api/internal/models"
	"halaqoh-api/internal/repository"
	token "halaqoh-api/pkg/jwt"
)

type Actor = token.Principal

func requireRole(actor Actor, roles ...string) error {
	for _, role := range roles {
		if actor.Role == role {
			return nil
		}
	}
	if actor.Role == "" {
		return ErrUnauthorized
	}
	return ErrForbidden
}

func canReadStudent(ctx context.Context, repos *repository.Repositories, actor Actor, studentID, yearID, semesterID uuid.UUID) error {
	switch actor.Role {
	case models.RoleAdmin, models.RoleKepala:
		return nil
	case models.RoleGuru:
		if actor.TeacherID == nil {
			return ErrForbidden
		}
		ok, err := repos.Access.TeacherCanAccessStudent(ctx, *actor.TeacherID, studentID, yearID, semesterID)
		if err != nil {
			return fmt.Errorf("check teacher student access: %w", err)
		}
		if !ok {
			return ErrForbidden
		}
		return nil
	default:
		return ErrUnauthorized
	}
}

func canWriteStudentInGroup(ctx context.Context, repos *repository.Repositories, actor Actor, studentID, groupID, yearID, semesterID uuid.UUID) error {
	switch actor.Role {
	case models.RoleAdmin:
		return nil
	case models.RoleGuru:
		if actor.TeacherID == nil {
			return ErrForbidden
		}
		ok, err := repos.Access.TeacherCanAssessStudent(ctx, *actor.TeacherID, studentID, groupID, yearID, semesterID)
		if err != nil {
			return fmt.Errorf("check teacher group access: %w", err)
		}
		if !ok {
			return ErrForbidden
		}
		return nil
	case models.RoleKepala:
		return ErrForbidden
	default:
		return ErrUnauthorized
	}
}
