package routes

import (
	"time"

	"github.com/gin-gonic/gin"
	"halaqoh-api/internal/handler"
	"halaqoh-api/internal/middleware"
	"halaqoh-api/pkg/jwt"
)

type Dependencies struct {
	Handlers          *handler.Handlers
	Tokens            *jwt.Manager
	PrincipalResolver middleware.PrincipalResolver
	AllowedOrigins    []string
	LoginLimit        int
	LoginWindow       time.Duration
}

func Register(engine *gin.Engine, deps Dependencies) {
	engine.Use(gin.Logger(), middleware.Recovery(), middleware.CORS(deps.AllowedOrigins))
	registerSwagger(engine)
	api := engine.Group("/api/v1")
	auth := api.Group("/auth")
	limiter := middleware.NewLoginRateLimiter(deps.LoginLimit, deps.LoginWindow)
	auth.POST("/login", limiter.Middleware(), deps.Handlers.Login)
	auth.POST("/refresh", deps.Handlers.Refresh)

	protected := api.Group("")
	protected.Use(middleware.Authenticate(deps.Tokens, deps.PrincipalResolver))
	protected.POST("/auth/logout", deps.Handlers.Logout)
	protected.GET("/auth/me", deps.Handlers.Me)

	admin := protected.Group("")
	admin.Use(middleware.RequireRoles("ADMIN"))
	admin.GET("/users", deps.Handlers.ListUsers)
	admin.POST("/users", deps.Handlers.CreateUser)
	admin.GET("/users/:id", deps.Handlers.GetUser)
	admin.PUT("/users/:id", deps.Handlers.UpdateUser)
	admin.DELETE("/users/:id", deps.Handlers.DeleteUser)

	students := protected.Group("/students")
	students.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListStudents)
	students.POST("", middleware.RequireRoles("ADMIN"), deps.Handlers.CreateStudent)
	students.GET("/:id", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GetStudent)
	students.PUT("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.UpdateStudent)
	students.DELETE("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.DeleteStudent)
	students.POST("/:id/class-enrollments", middleware.RequireRoles("ADMIN"), deps.Handlers.AssignStudentClass)

	teachers := protected.Group("/teachers")
	teachers.GET("", middleware.RequireRoles("ADMIN", "KEPALA"), deps.Handlers.ListTeachers)
	teachers.POST("", middleware.RequireRoles("ADMIN"), deps.Handlers.CreateTeacher)
	teachers.GET("/:id", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GetTeacher)
	teachers.PUT("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.UpdateTeacher)
	teachers.DELETE("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.DeleteTeacher)

	classes := protected.Group("/classes")
	classes.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListClasses)
	classes.POST("", middleware.RequireRoles("ADMIN"), deps.Handlers.CreateClass)
	classes.GET("/:id", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GetClass)
	classes.PUT("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.UpdateClass)
	classes.DELETE("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.DeleteClass)

	years := protected.Group("/academic-years")
	years.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListAcademicYears)
	years.POST("", middleware.RequireRoles("ADMIN"), deps.Handlers.CreateAcademicYear)
	years.GET("/:id", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GetAcademicYear)
	years.PUT("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.UpdateAcademicYear)
	years.DELETE("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.DeleteAcademicYear)

	semesters := protected.Group("/semesters")
	semesters.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListSemesters)
	semesters.POST("", middleware.RequireRoles("ADMIN"), deps.Handlers.CreateSemester)
	semesters.GET("/:id", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GetSemester)
	semesters.PUT("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.UpdateSemester)
	semesters.DELETE("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.DeleteSemester)

	halaqoh := protected.Group("/halaqoh")
	halaqoh.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListHalaqoh)
	halaqoh.POST("", middleware.RequireRoles("ADMIN"), deps.Handlers.CreateHalaqoh)
	halaqoh.GET("/:id", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GetHalaqoh)
	halaqoh.PUT("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.UpdateHalaqoh)
	halaqoh.DELETE("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.DeleteHalaqoh)
	halaqoh.GET("/:id/members", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListHalaqohMembers)
	halaqoh.POST("/:id/members", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.AddHalaqohMembers)
	halaqoh.DELETE("/:id/members/:studentId", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.RemoveHalaqohMember)

	attendance := protected.Group("/attendance")
	attendance.POST("", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.CreateAttendance)
	attendance.POST("/bulk", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.CreateAttendanceBulk)
	attendance.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListAttendance)
	attendance.GET("/summary", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.AttendanceSummary)
	attendance.GET("/:id", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GetAttendance)
	attendance.PUT("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.UpdateAttendance)
	attendance.DELETE("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.DeleteAttendance)

	iqra := protected.Group("/iqra/progress")
	iqra.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListIqra)
	iqra.POST("", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.CreateIqra)
	iqra.GET("/:id", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GetIqra)
	iqra.PUT("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.UpdateIqra)
	iqra.DELETE("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.DeleteIqra)

	categories := protected.Group("/assessment-categories")
	categories.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListAssessmentCategories)
	categories.POST("", middleware.RequireRoles("ADMIN"), deps.Handlers.CreateAssessmentCategory)
	categories.PUT("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.UpdateAssessmentCategory)
	categories.DELETE("/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.DeleteAssessmentCategory)

	assessments := protected.Group("/assessments")
	assessments.POST("", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.CreateAssessment)
	assessments.POST("/bulk", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.CreateAssessmentBulk)
	assessments.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListAssessments)
	assessments.GET("/:id", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GetAssessment)
	assessments.PUT("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.UpdateAssessment)
	assessments.DELETE("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.DeleteAssessment)

	tahfidz := protected.Group("/tahfidz")
	tahfidz.GET("/materials", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListTahfidzMaterials)
	tahfidz.POST("/materials", middleware.RequireRoles("ADMIN"), deps.Handlers.CreateTahfidzMaterial)
	tahfidz.PUT("/materials/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.UpdateTahfidzMaterial)
	tahfidz.DELETE("/materials/:id", middleware.RequireRoles("ADMIN"), deps.Handlers.DeleteTahfidzMaterial)
	tahfidz.POST("/assessments", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.CreateTahfidzAssessment)
	tahfidz.POST("/assessments/bulk", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.CreateTahfidzBulk)
	tahfidz.GET("/assessments", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListTahfidzAssessments)
	tahfidz.PUT("/assessments/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.UpdateTahfidzAssessment)
	tahfidz.DELETE("/assessments/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.DeleteTahfidzAssessment)

	attitude := protected.Group("/attitude-assessments")
	attitude.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListAttitudeAssessments)
	attitude.POST("", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.CreateAttitudeAssessment)
	attitude.PUT("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.UpdateAttitudeAssessment)
	attitude.DELETE("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.DeleteAttitudeAssessment)

	notes := protected.Group("/teacher-notes")
	notes.GET("", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.ListTeacherNotes)
	notes.POST("", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.CreateTeacherNote)
	notes.PUT("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.UpdateTeacherNote)
	notes.DELETE("/:id", middleware.RequireRoles("ADMIN", "GURU"), deps.Handlers.DeleteTeacherNote)

	reports := protected.Group("/reports")
	reports.GET("/students/:studentId", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GenerateCurrentReport)
	reports.GET("/students/:studentId/semester/:semesterId", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GenerateSemesterReport)
	reports.GET("/students/:studentId/academic-year/:academicYearId", middleware.RequireRoles("ADMIN", "GURU", "KEPALA"), deps.Handlers.GenerateAcademicYearReport)
}
