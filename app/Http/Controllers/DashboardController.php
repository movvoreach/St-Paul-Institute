<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseModule;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Quiz;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    use ScopesCourseAccess;

    /**
     * Admin console dashboard.
     *
     *  - Admins see the whole school.
     *  - Teachers / course managers see only the courses they teach
     *    (course_teacher, or courses they wrote homework/quizzes for).
     *  - Students never reach this page: the admin login sends them to the
     *    student portal, which has its own dashboard.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $this->isAdmin($user);

        // null = every course (admins, or a staff member with no courses yet)
        $courseIds = $isAdmin ? null : $this->managedCourseIds($user);
        $scoped = $courseIds !== null;
        $dashRole = $isAdmin ? 'admin' : 'teacher';

        $inScope = function ($query, string $column = 'course_id') use ($courseIds) {
            return $courseIds === null ? $query : $query->whereIn($column, $courseIds);
        };

        $totalCourses = $inScope(Course::query())->count();
        $activeCourses = $inScope(Course::query())->where(function ($q) {
            $q->where('visibility', 'public')
              ->orWhereNull('visibility')
              ->orWhere('visibility', 'published');
        })->count();

        $totalEnrollments = $inScope(Enrollment::query())->count();
        $totalStudents = $scoped
            ? $inScope(Enrollment::query())->distinct()->count('student_id')
            : Student::count();
        $totalTeachers = Teacher::count();
        $totalLessons = $inScope(ContentLesson::query())->count();
        $totalModules = $inScope(CourseModule::query())->count();
        $totalCategories = CourseCategory::count();
        $totalDepartments = Department::count();
        $totalFaculties = Faculty::count();

        // Teacher-only workload numbers
        $homeworkIds = $inScope(Homework::query())->pluck('id');
        $totalHomework = $homeworkIds->count();
        $totalQuizzes = $inScope(Quiz::query())->count();
        $toGrade = HomeworkSubmission::whereIn('homework_id', $homeworkIds)
            ->where('status', 'submitted')
            ->count();

        $completedEnrollments = $inScope(Enrollment::query())->where('status', 'completed')->count();
        $completionRate = $totalEnrollments > 0
            ? round(($completedEnrollments / $totalEnrollments) * 100)
            : 0;

        $recentEnrollments = $inScope(Enrollment::with(['student', 'course']))
            ->latest('enrollment_date')
            ->latest('created_at')
            ->take(6)
            ->get();

        $popularCourses = $inScope(Course::withCount('enrollments'))
            ->orderByDesc('enrollments_count')
            ->take(5)
            ->get();
        $maxEnrollments = $popularCourses->max('enrollments_count') ?: 1;

        $recentCourses = $inScope(Course::with(['category']))
            ->withCount(['enrollments', 'courseModules'])
            ->latest()
            ->take(5)
            ->get();

        $recentStudents = $scoped
            ? $this->studentsIn($courseIds)
            : Student::latest()->take(5)->get();

        // Teacher workspace: my courses, grading queue, at-risk students, deadlines.
        $workspace = $scoped ? app(\App\Services\TeacherDashboardService::class)->build($courseIds) : null;

        return view('dashboard.dashboard', compact(
            'workspace',
            'dashRole',
            'scoped',
            'totalCourses',
            'activeCourses',
            'totalStudents',
            'totalTeachers',
            'totalEnrollments',
            'totalLessons',
            'totalModules',
            'totalCategories',
            'totalDepartments',
            'totalFaculties',
            'totalHomework',
            'totalQuizzes',
            'toGrade',
            'completionRate',
            'completedEnrollments',
            'recentEnrollments',
            'popularCourses',
            'maxEnrollments',
            'recentCourses',
            'recentStudents'
        ));
    }

    /** The five newest students enrolled in the given courses. */
    private function studentsIn(Collection $courseIds): Collection
    {
        $ids = Enrollment::whereIn('course_id', $courseIds)->pluck('student_id')->unique();

        return Student::whereIn('student_id', $ids)->latest()->take(5)->get();
    }
}
