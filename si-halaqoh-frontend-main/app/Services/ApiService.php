<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class ApiService
{
    public static function baseUrl(): string
    {
        return rtrim(env('BACKEND_API_URL', 'http://127.0.0.1:8080/api/v1'), '/');
    }

    public static function getToken(): ?string
    {
        return Session::get('api_token');
    }

    public static function client()
    {
        $token = self::getToken();
        $request = Http::baseUrl(self::baseUrl())->acceptJson();

        if ($token) {
            $request = $request->withToken($token);
        }

        return $request;
    }

    public static function login(string $username, string $password)
    {
        return Http::baseUrl(self::baseUrl())->acceptJson()->post('/auth/login', [
            'username' => $username,
            'password' => $password,
        ]);
    }

    public static function me()
    {
        return self::client()->get('/auth/me');
    }

    public static function getStudents(array $params = [])
    {
        if (!isset($params['is_active'])) {
            $params['is_active'] = 'true';
        }
        return self::client()->get('/students', $params);
    }

    public static function getStudent(string $id)
    {
        return self::client()->get("/students/{$id}");
    }

    public static function createStudent(array $data)
    {
        return self::client()->post('/students', $data);
    }

    public static function updateStudent(string $id, array $data)
    {
        return self::client()->put("/students/{$id}", $data);
    }

    public static function deleteStudent(string $id)
    {
        return self::client()->delete("/students/{$id}");
    }

    public static function assignStudentClass(string $studentId, array $data)
    {
        return self::client()->post("/students/{$studentId}/class-enrollments", $data);
    }

    public static function getTeachers(array $params = [])
    {
        if (!isset($params['is_active'])) {
            $params['is_active'] = 'true';
        }
        return self::client()->get('/teachers', $params);
    }

    public static function getTeacher(string $id)
    {
        return self::client()->get("/teachers/{$id}");
    }

    public static function createTeacher(array $data)
    {
        return self::client()->post('/teachers', $data);
    }

    public static function updateTeacher(string $id, array $data)
    {
        return self::client()->put("/teachers/{$id}", $data);
    }

    public static function deleteTeacher(string $id)
    {
        return self::client()->delete("/teachers/{$id}");
    }

    public static function getUsers(array $params = [])
    {
        return self::client()->get('/users', $params);
    }

    public static function getUser(string $id)
    {
        return self::client()->get("/users/{$id}");
    }

    public static function createUser(array $data)
    {
        return self::client()->post('/users', $data);
    }

    public static function updateUser(string $id, array $data)
    {
        return self::client()->put("/users/{$id}", $data);
    }

    public static function deleteUser(string $id)
    {
        return self::client()->delete("/users/{$id}");
    }

    public static function getHalaqohMembers(string $id, array $params = [])
    {
        return self::client()->get("/halaqoh/{$id}/members", $params);
    }

    public static function getAcademicYears(array $params = [])
    {
        return self::client()->get('/academic-years', $params);
    }

    public static function getSemesters(array $params = [])
    {
        return self::client()->get('/semesters', $params);
    }

    public static function getClasses(array $params = [])
    {
        return self::client()->get('/classes', $params);
    }

    public static function getClass(string $id)
    {
        return self::client()->get("/classes/{$id}");
    }

    public static function createClass(array $data)
    {
        return self::client()->post('/classes', $data);
    }

    public static function updateClass(string $id, array $data)
    {
        return self::client()->put("/classes/{$id}", $data);
    }

    public static function deleteClass(string $id)
    {
        return self::client()->delete("/classes/{$id}");
    }

    public static function getHalaqoh(array $params = [])
    {
        return self::client()->get('/halaqoh', $params);
    }

    public static function getHalaqohDetail(string $id)
    {
        return self::client()->get("/halaqoh/{$id}");
    }

    public static function createHalaqoh(array $data)
    {
        return self::client()->post('/halaqoh', $data);
    }

    public static function updateHalaqoh(string $id, array $data)
    {
        return self::client()->put("/halaqoh/{$id}", $data);
    }

    public static function deleteHalaqoh(string $id)
    {
        return self::client()->delete("/halaqoh/{$id}");
    }

    public static function addHalaqohMembers(string $id, array $studentIds)
    {
        return self::client()->post("/halaqoh/{$id}/members", ['student_ids' => $studentIds]);
    }

    public static function removeHalaqohMember(string $id, string $studentId)
    {
        return self::client()->delete("/halaqoh/{$id}/members/{$studentId}");
    }

    public static function createAcademicYear(array $data)
    {
        return self::client()->post('/academic-years', $data);
    }

    public static function updateAcademicYear(string $id, array $data)
    {
        return self::client()->put("/academic-years/{$id}", $data);
    }

    public static function deleteAcademicYear(string $id)
    {
        return self::client()->delete("/academic-years/{$id}");
    }

    public static function createSemester(array $data)
    {
        return self::client()->post('/semesters', $data);
    }

    public static function updateSemester(string $id, array $data)
    {
        return self::client()->put("/semesters/{$id}", $data);
    }

    public static function deleteSemester(string $id)
    {
        return self::client()->delete("/semesters/{$id}");
    }

    public static function getAttendance(array $params = [])
    {
        return self::client()->get('/attendance', $params);
    }

    public static function getAttendanceSummary(array $params = [])
    {
        return self::client()->get('/attendance/summary', $params);
    }

    public static function createAttendance(array $data)
    {
        return self::client()->post('/attendance', $data);
    }

    public static function createAttendanceBulk(array $items)
    {
        return self::client()->post('/attendance/bulk', ['items' => $items]);
    }

    public static function updateAttendance(string $id, array $data)
    {
        return self::client()->put("/attendance/{$id}", $data);
    }

    public static function getIqraProgress(array $params = [])
    {
        return self::client()->get('/iqra/progress', $params);
    }

    public static function createIqraProgress(array $data)
    {
        return self::client()->post('/iqra/progress', $data);
    }

    public static function deleteIqraProgress(string $id)
    {
        return self::client()->delete("/iqra/progress/{$id}");
    }

    public static function updateIqraProgress(string $id, array $data)
    {
        return self::client()->put("/iqra/progress/{$id}", $data);
    }

    public static function getAssessments(array $params = [])
    {
        return self::client()->get('/assessments', $params);
    }

    public static function getAssessmentCategories(array $params = [])
    {
        return self::client()->get('/assessment-categories', $params);
    }

    public static function createAssessmentCategory(array $data)
    {
        return self::client()->post('/assessment-categories', $data);
    }

    public static function updateAssessmentCategory(string $id, array $data)
    {
        return self::client()->put("/assessment-categories/{$id}", $data);
    }

    public static function deleteAssessmentCategory(string $id)
    {
        return self::client()->delete("/assessment-categories/{$id}");
    }

    public static function createAssessment(array $data)
    {
        return self::client()->post('/assessments', $data);
    }

    public static function createAssessmentBulk(array $items)
    {
        return self::client()->post('/assessments/bulk', ['items' => $items]);
    }

    public static function deleteAssessment(string $id)
    {
        return self::client()->delete("/assessments/{$id}");
    }

    public static function updateAssessment(string $id, array $data)
    {
        return self::client()->put("/assessments/{$id}", $data);
    }

    public static function getTahfidzAssessments(array $params = [])
    {
        return self::client()->get('/tahfidz/assessments', $params);
    }

    public static function createTahfidzAssessment(array $data)
    {
        return self::client()->post('/tahfidz/assessments', $data);
    }

    public static function createTahfidzAssessmentBulk(array $items)
    {
        return self::client()->post('/tahfidz/assessments/bulk', ['items' => $items]);
    }

    public static function deleteTahfidzAssessment(string $id)
    {
        return self::client()->delete("/tahfidz/assessments/{$id}");
    }

    public static function updateTahfidzAssessment(string $id, array $data)
    {
        return self::client()->put("/tahfidz/assessments/{$id}", $data);
    }

    public static function getStudentReport(string $studentId)
    {
        return self::client()->get("/reports/students/{$studentId}");
    }

    public static function getStudentReportForSemester(string $studentId, string $semesterId)
    {
        return self::client()->get("/reports/students/{$studentId}/semester/{$semesterId}");
    }

    public static function getTahfidzMaterials(array $params = [])
    {
        return self::client()->get('/tahfidz/materials', $params);
    }

    public static function createTahfidzMaterial(array $data)
    {
        return self::client()->post('/tahfidz/materials', $data);
    }

    public static function updateTahfidzMaterial(string $id, array $data)
    {
        return self::client()->put("/tahfidz/materials/{$id}", $data);
    }

    public static function deleteTahfidzMaterial(string $id)
    {
        return self::client()->delete("/tahfidz/materials/{$id}");
    }
}