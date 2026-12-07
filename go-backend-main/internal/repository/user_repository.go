package repository

import (
	"context"
	"github.com/google/uuid"
	"gorm.io/gorm"
	"gorm.io/gorm/clause"
	"halaqoh-api/internal/models"
	"time"
)

type UserRepository struct{ db *gorm.DB }

func NewUserRepository(db *gorm.DB) *UserRepository { return &UserRepository{db: db} }

func (r *UserRepository) Create(ctx context.Context, user *models.User) error {
	return r.db.WithContext(ctx).Create(user).Error
}

func (r *UserRepository) FindByID(ctx context.Context, id uuid.UUID) (*models.User, error) {
	var user models.User
	if err := r.db.WithContext(ctx).First(&user, "id = ?", id).Error; err != nil {
		return nil, err
	}
	return &user, nil
}

func (r *UserRepository) FindByUsername(ctx context.Context, username string) (*models.User, error) {
	var user models.User
	if err := r.db.WithContext(ctx).Where("username = ?", username).First(&user).Error; err != nil {
		return nil, err
	}
	return &user, nil
}

func (r *UserRepository) FindByEmail(ctx context.Context, email string) (*models.User, error) {
	var user models.User
	if err := r.db.WithContext(ctx).Where("email = ?", email).First(&user).Error; err != nil {
		return nil, err
	}
	return &user, nil
}

func (r *UserRepository) Update(ctx context.Context, user *models.User) error {
	return r.db.WithContext(ctx).Save(user).Error
}

func (r *UserRepository) Delete(ctx context.Context, id uuid.UUID) error {
	return r.db.WithContext(ctx).Delete(&models.User{}, "id = ?", id).Error
}

func (r *UserRepository) List(ctx context.Context, page PageRequest, search, role string) ([]models.User, PageMeta, error) {
	page = page.Normalize()
	query := r.db.WithContext(ctx).Model(&models.User{})
	if search != "" {
		query = query.Where("(full_name ILIKE ? OR username ILIKE ? OR email ILIKE ?)", "%"+search+"%", "%"+search+"%", "%"+search+"%")
	}
	if role != "" {
		query = query.Where("role = ?", role)
	}
	var total int64
	if err := query.Count(&total).Error; err != nil {
		return nil, PageMeta{}, err
	}
	var users []models.User
	allowed := map[string]string{"": "full_name", "name": "full_name", "created_at": "created_at"}
	err := applyOrdering(query, page, allowed).Offset((page.Page - 1) * page.Limit).Limit(page.Limit).Find(&users).Error
	return users, NewPageMeta(page, total), err
}

func (r *UserRepository) CreateRefreshToken(ctx context.Context, token *models.UserRefreshToken) error {
	return r.db.WithContext(ctx).Create(token).Error
}

func (r *UserRepository) FindRefreshTokenForUpdate(ctx context.Context, tokenHash string) (*models.UserRefreshToken, error) {
	var token models.UserRefreshToken
	err := r.db.WithContext(ctx).Clauses(clause.Locking{Strength: "UPDATE"}).Where("token_hash = ?", tokenHash).First(&token).Error
	return &token, err
}

func (r *UserRepository) UpdateRefreshToken(ctx context.Context, token *models.UserRefreshToken) error {
	return r.db.WithContext(ctx).Save(token).Error
}

func (r *UserRepository) RevokeRefreshTokens(ctx context.Context, userID uuid.UUID, at time.Time) error {
	return r.db.WithContext(ctx).Model(&models.UserRefreshToken{}).
		Where("user_id = ? AND revoked_at IS NULL", userID).
		Update("revoked_at", at).Error
}

func (r *UserRepository) CountActiveAdmins(ctx context.Context) (int64, error) {
	var count int64
	err := r.db.WithContext(ctx).Model(&models.User{}).Where("role = ? AND is_active = true", models.RoleAdmin).Count(&count).Error
	return count, err
}

func (r *UserRepository) LockActiveAdmins(ctx context.Context) error {
    var users []models.User
    return r.db.WithContext(ctx).Clauses(clause.Locking{Strength: "UPDATE"}).
        Where("role = ? AND is_active = true", models.RoleAdmin).Order("id ASC").Find(&users).Error
}

func (r *UserRepository) CountByRole(ctx context.Context, role string) (int64, error) {
    var count int64
    err := r.db.WithContext(ctx).Model(&models.User{}).Where("role = ?", role).Count(&count).Error
    return count, err
}