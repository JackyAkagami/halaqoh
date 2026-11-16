package models

import (
	"time"

	"github.com/google/uuid"
)

type BaseModel struct {
	ID        uuid.UUID `gorm:"type:uuid;primaryKey;default:gen_random_uuid()" json:"id"`
	CreatedAt time.Time `json:"created_at"`
	UpdatedAt time.Time `json:"updated_at"`
}

const (
	RoleAdmin  = "ADMIN"
	RoleGuru   = "GURU"
	RoleKepala = "KEPALA"
)

const (
	AttendancePresent    = "HADIR"
	AttendanceSick       = "SAKIT"
	AttendancePermission = "IZIN"
	AttendanceAbsent     = "TANPA_KETERANGAN"
)

const (
	AssessmentTahsin   = "TAHSIN"
	AssessmentTahfidz  = "TAHFIDZ"
	AssessmentAttitude = "SIKAP"
)

const (
	ProgressInProgress = "IN_PROGRESS"
	ProgressCompleted  = "COMPLETED"
	TahfidzNotStarted  = "NOT_STARTED"
	TahfidzInProgress  = "IN_PROGRESS"
	TahfidzCompleted   = "COMPLETED"
)
