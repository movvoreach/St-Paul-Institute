<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Services\CourseService;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

use App\Models\Department;

class CourseController extends Controller
{
    use ScopesCourseAccess;

    public function __construct(private readonly CourseService $courseService)
    {
    }

    /**
     * Guests and admins see every course (guests get a read-only catalog);
     * teachers and course managers see only the courses they manage.
     * The student list for the enroll form is loaded only for users who may enroll.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $scope = $this->scopedCourseIds($user);

        $courses = $this->courseService->getAll();
        if ($scope !== null) {
            $courses = $courses->whereIn('course_id', $scope)->values();
        }
        $teachers = Teacher::all();
        $canAssignTeacher = $this->canAssignTeachers($user);
        $canEnroll = (bool) $user?->hasPermission('enrollments.create');
        $students = $canEnroll ? Student::all() : collect();

        $enrolledStudentsMap = Enrollment::select('course_id', 'student_id')
            ->whereIn('course_id', $courses->pluck('course_id'))
            ->get()
            ->groupBy('course_id')
            ->map(function ($items) {
                return $items->pluck('student_id');
            });

        $assignedTeachersMap = DB::table('course_teacher')
            ->select('course_id', 'teacher_id')
            ->get()
            ->groupBy('course_id')
            ->map(function ($items) {
                return $items->pluck('teacher_id');
            });

        return view('courses.index', compact('courses', 'teachers', 'students', 'enrolledStudentsMap', 'assignedTeachersMap', 'canAssignTeacher', 'canEnroll'));
    }

    public function assignTeacher(Request $request): RedirectResponse
    {
        // A teacher must not be able to add themselves to someone else's course.
        abort_unless($this->canAssignTeachers($request->user()), 403);

        $request->validate([
            'course_id' => 'required|exists:courses,course_id',
            'teacher_id' => 'required|exists:teachers,teacher_id',
        ]);

        $course = Course::findOrFail($request->course_id);
        
        if (!$course->teachers()->where('teachers.teacher_id', $request->teacher_id)->exists()) {
            $course->teachers()->attach($request->teacher_id);
        }

        return back()->with('success', 'បានចាត់តាំងគ្រូដោយជោគជ័យ។');
    }

    public function create(): View
    {
        $courseCode = $this->courseService->generateCode();
        $courseCategories = CourseCategory::orderBy('category_name')->get();
        $departments = Department::orderBy('department_name')->get();

        return view('courses.create', compact('courseCode', 'courseCategories', 'departments'));
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $data = $this->restrictCourseInput($request->user(), $request->validated(), true);
        $course = $this->courseService->create($data, $request->user()->id);

        return redirect()
            ->route('courses.index')
            ->with('success', $course->visibility === 'private' && ! $request->user()->hasPermission('courses.publish')
                ? 'បានបង្កើតវគ្គសិក្សា។ វគ្គសិក្សានេះកំពុងរង់ចាំការអនុម័ត (Waiting for admin approval).'
                : 'បានបង្កើតវគ្គសិក្សាដោយជោគជ័យ។');
    }

    /** Admin approves a course: students can see it. */
    public function approve(Request $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);
        $course->update(['visibility' => 'public']);

        return back()->with('success', 'បានអនុម័តវគ្គសិក្សា (Course approved).');
    }

    /** Admin rejects / unpublishes a course: hidden from students again. */
    public function reject(Request $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);
        $course->update(['visibility' => 'private']);

        return back()->with('success', 'បានបដិសេធវគ្គសិក្សា (Course hidden from students).');
    }

    public function edit(Request $request, Course $course): View
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);

        $courseCategories = CourseCategory::orderBy('category_name')->get();
        $departments = Department::orderBy('department_name')->get();

        return view('courses.edit', compact('course', 'courseCategories', 'departments'));
    }

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);

        $this->courseService->update($course, $this->restrictCourseInput($request->user(), $request->validated(), false));

        return redirect()
            ->route('courses.index')
            ->with('success', 'បានកែប្រែវគ្គសិក្សាដោយជោគជ័យ។');
    }

    public function destroy(Request $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);

        $this->courseService->delete($course);

        return redirect()
            ->route('courses.index')
            ->with('success', 'បានលុបវគ្គសិក្សាដោយជោគជ័យ។');
    }
}
