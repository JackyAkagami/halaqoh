package repository

import (
	"context"
	"github.com/google/uuid"
	"gorm.io/gorm"
)

// AccessRepository exposes database facts used by service-layer authorization.
// The service still decides whether a role/action is permitted.
type AccessRepository struct{ db *gorm.DB }

func NewAccessRepository(db *gorm.DB) *AccessRepository { return &AccessRepository{db: db} }

func (r *AccessRepository) TeacherOwnsGroup(ctx context.Context, teacherID, groupID, yearID, semesterID uuid.UUID) (bool, error) {
	var count int64
	err := r.db.WithContext(ctx).Table("halaqoh_groups").Where("id = ? AND teacher_id = ? AND academic_year_id = ? AND semester_id = ? AND is_active = true", groupID, teacherID, yearID, semesterID).Count(&count).Error
	return count > 0, err
}

func (r *AccessRepository) TeacherCanAssessStudent(ctx context.Context, teacherID, studentID, groupID, yearID, semesterID uuid.UUID) (bool, error) {
	var count int64
	err := r.db.WithContext(ctx).Table("halaqoh_members hm").
		Joins("JOIN halaqoh_groups hg ON hg.id = hm.halaqoh_group_id").
		Where("hm.student_id = ? AND hm.halaqoh_group_id = ? AND hm.is_active = true AND hg.teacher_id = ? AND hg.academic_year_id = ? AND hg.semester_id = ? AND hg.is_active = true", studentID, groupID, teacherID, yearID, semesterID).
		Count(&count).Error
	return count > 0, err
}

func (r *AccessRepository) TeacherCanAccessStudent(ctx context.Context, teacherID, studentID, yearID, semesterID uuid.UUID) (bool, error) {
	var count int64
	err := r.db.WithContext(ctx).Raw(`
		SELECT 1
		WHERE EXISTS (
			SELECT 1 FROM halaqoh_members hm
			JOIN halaqoh_groups hg ON hg.id = hm.halaqoh_group_id
			WHERE hm.student_id = ? AND hm.is_active = true AND hg.teacher_id = ?
			  AND hg.academic_year_id = ? AND hg.semester_id = ? AND hg.is_active = true
		) OR EXISTS (
			SELECT 1 FROM student_class_enrollments sce
			JOIN classes c ON c.id = sce.class_id AND c.academic_year_id = sce.academic_year_id
			WHERE sce.student_id = ? AND sce.academic_year_id = ? AND c.homeroom_teacher_id = ?
		)`, studentID, teacherID, yearID, semesterID, studentID, yearID, teacherID).Scan(&count).Error
	return count > 0, err
}

func (r *AccessRepository) StudentHasClassEnrollment(ctx context.Context, studentID, classID, yearID uuid.UUID) (bool, error) {
	var count int64
	err := r.db.WithContext(ctx).Table("student_class_enrollments").Where("student_id = ? AND class_id = ? AND academic_year_id = ?", studentID, classID, yearID).Count(&count).Error
	return count > 0, err
}

func (r *AccessRepository) TeacherCanAccessStudentCurrently(ctx context.Context, teacherID, studentID uuid.UUID) (bool, error) {
	var count int64
	err := r.db.WithContext(ctx).Raw(`
		SELECT 1
		WHERE EXISTS (
			SELECT 1 FROM halaqoh_members hm JOIN halaqoh_groups hg ON hg.id = hm.halaqoh_group_id
			WHERE hm.student_id = ? AND hm.is_active = true AND hg.teacher_id = ? AND hg.is_active = true
		) OR EXISTS (
			SELECT 1 FROM student_class_enrollments sce
			JOIN classes c ON c.id = sce.class_id AND c.academic_year_id = sce.academic_year_id
			JOIN academic_years ay ON ay.id = sce.academic_year_id AND ay.is_active = true
			WHERE sce.student_id = ? AND c.homeroom_teacher_id = ?
		)`, studentID, teacherID, studentID, teacherID).Scan(&count).Error
	return count > 0, err
}

func (r *AccessRepository) TeacherOwnsClass(ctx context.Context, teacherID, classID, yearID uuid.UUID) (bool, error) {
	var count int64
	err := r.db.WithContext(ctx).Table("classes").Where("id = ? AND homeroom_teacher_id = ? AND academic_year_id = ?", classID, teacherID, yearID).Count(&count).Error
	return count > 0, err
}
