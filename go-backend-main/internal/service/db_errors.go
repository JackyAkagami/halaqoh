package service

import (
	"errors"
	"fmt"
)

type sqlStater interface{ SQLState() string }

func persistenceError(err error) error {
	if err == nil {
		return nil
	}
	var state sqlStater
	if errors.As(err, &state) {
		switch state.SQLState() {
		case "23505":
			return fmt.Errorf("%w: data unik sudah digunakan", ErrConflict)
		case "23503":
			return fmt.Errorf("%w: data masih digunakan oleh relasi lain", ErrConflict)
		case "23514", "22P02":
			return fmt.Errorf("%w: data relasi atau nilai tidak valid", ErrValidation)
		}
	}
	return err
}
