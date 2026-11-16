package service

import "errors"

var (
	ErrNotFound     = errors.New("not found")
	ErrUnauthorized = errors.New("unauthorized")
	ErrForbidden    = errors.New("forbidden")
	ErrValidation   = errors.New("validation failed")
	ErrConflict     = errors.New("conflict")
	ErrBadRequest   = errors.New("bad request")
)

type ValidationError struct {
	Field   string
	Message string
}

type FieldErrors map[string][]string

type ValidationErrors struct{ Fields FieldErrors }

func (e *ValidationErrors) Error() string        { return ErrValidation.Error() }
func (e *ValidationErrors) Is(target error) bool { return target == ErrValidation }

func invalid(field, message string) error {
	return &ValidationErrors{Fields: FieldErrors{field: {message}}}
}
