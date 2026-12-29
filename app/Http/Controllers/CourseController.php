<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\AuditLog;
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

        // Lesson counts only (not every lesson row), and the teacher scope applied in SQL.
        $courses = Course::with(['category', 'department', 'teachers'])->withCount('lessons')
            ->when($scope !== null, fn ($q) => $q->whereIn('course_id', $scope))
            ->latest('course_id')->get();
        $approvalCounts = $courses->whereNull('archived_at')->countBy(fn ($c) => $c->approval_status ?? 'approved');
        $approval = $request->query('approval');
        if (isset(Course::APPROVAL_STATUSES[$approval])) {
            $courses = $courses->where('approval_status', $approval)->whereNull('archived_at')->values();
        } elseif ($approval === 'archived') {
            $courses = $courses->whereNotNull('archived_at')->values();
        }
        $teachers = Teacher::all();
        $canAssignTeacher = $this->canAssignTeachers($user);
        $canEnroll = (bool) $user?->hasPermission('enrollments.create');
        $students = $canEnroll ? Student::notArchived()->orderBy('first_name')->get(['student_id', 'student_code', 'first_name', 'last_name', 'first_name_latin', 'last_name_latin']) : collect();

        $enrolledStudentsMap = Enrollment::select('course_id', 'student_id')
            ->whereHas('student')
            ->distinct()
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

        return view('courses.index', compact('courses', 'teachers', 'students', 'enrolledStudentsMap', 'assignedTeachersMap', 'canAssignTeacher', 'canEnroll', 'approvalCounts', 'approval'));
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

        return back()->with('success', __('បានចាត់តាំងគ្រូដោយជោគជ័យ។'));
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
        // Admin-created courses are approved immediately, so make them visible
        // by default unless the admin explicitly chooses another visibility.
        if ($request->user()->hasPermission('courses.publish') && empty($data['visibility'])) {
            $data['visibility'] = 'public';
        }
        $course = $this->courseService->create($data, $request->user()->id);

        return redirect()
            ->route('courses.index')
            ->with('success', $course->visibility === 'private' && ! $request->user()->hasPermission('courses.publish')
                ? __('បានបង្កើតវគ្គសិក្សា។ វគ្គសិក្សានេះកំពុងរង់ចាំការអនុម័ត (Waiting for admin approval).')
                : __('បានបង្កើតវគ្គសិក្សាដោយជោគជ័យ។'));
    }

    /** Teacher sends a draft / rejected course to the reviewers. */
    public function submit(Request $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);
        if (! $course->canBeSubmitted()) {
            return back()->withErrors(['course' => __('មានតែវគ្គព្រាង ឬវគ្គដែលត្រូវបានបដិសេធប៉ុណ្ណោះដែលអាចស្នើបាន។')]);
        }
        $this->courseService->submitForReview($course, $request->user());

        return back()->with('success', __('បានផ្ញើ ').$course->course_code.__(' ទៅអ្នកគ្រប់គ្រងដើម្បីអនុម័ត (Submitted for review).'));
    }

    /** Reviewer approves: students can see it with the chosen visibility. */
    public function approve(Request $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);
        $data = $request->validate([
            'visibility' => ['nullable', 'in:public,private,university_students'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($course->isArchived()) {
            return back()->withErrors(['course' => __('វគ្គសិក្សានេះនៅក្នុងបណ្ណសារ។ សូមស្ដារវិញជាមុនសិន។')]);
        }
        $visibility = $data['visibility'] ?? ($course->visibility === 'private' ? 'public' : $course->visibility);
        $this->courseService->approve($course, $request->user(), $visibility, $data['review_note'] ?? null);

        return back()->with('success', __('បានអនុម័ត ').$course->course_code.' (Course approved).');
    }

    /** Reviewer sends the course back to its teacher with a reason. */
    public function reject(Request $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);
        $data = $request->validate(['review_note' => ['required', 'string', 'min:5', 'max:1000']], [
            'review_note.required' => __('សូមសរសេរមូលហេតុ ដើម្បីឱ្យគ្រូដឹងថាត្រូវកែអ្វី។ (A reason is required.)'),
        ]);
        if ($course->isApproved() && $this->courseService->historyCounts($course)) {
            return back()->withErrors(['course' => __('វគ្គសិក្សានេះមាននិស្សិតកំពុងសិក្សា — មិនអាចបដិសេធបានទេ។ ប្រើ "បណ្ណសារ" ឬកែភាពមើលឃើញជំនួសវិញ។')]);
        }
        $this->courseService->reject($course, $request->user(), $data['review_note']);

        return back()->with('success', __('បានបដិសេធ ').$course->course_code.__(' ហើយបានជូនដំណឹងគ្រូ (Changes requested).'));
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
            ->with('success', __('បានកែប្រែវគ្គសិក្សាដោយជោគជ័យ។'));
    }

    public function destroy(Request $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);

        // Never delete a course that students have history in: offer archiving instead.
        if ($history = $this->courseService->historyCounts($course)) {
            $list = collect($history)->map(fn ($n, $label) => "{$n} {$label}")->implode(', ');

            return back()->withErrors([
                'course' => __('មិនអាចលុបវគ្គសិក្សា :course_code បានទេ ព្រោះមានប្រវត្តិសិក្សា (:list)។ សូមប្រើ "រក្សាទុកក្នុងបណ្ណសារ" ជំនួសវិញ។ (This course has academic history; archive it instead.)', ['course_code' => $course->course_code, 'list' => $list]),
            ]);
        }

        $this->courseService->delete($course);
        AuditLog::record('course.deleted', null, "Deleted empty course {$course->course_code} {$course->course_name}", ['course_id' => $course->course_id]);

        return redirect()
            ->route('courses.index')
            ->with('success', __('បានលុបវគ្គសិក្សាដោយជោគជ័យ។'));
    }

    /** Archive: hidden from the catalogue and closed for enrolment; all history kept. */
    public function archive(Request $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);
        $this->courseService->archive($course, $request->user());

        return back()->with('success', __('បានរក្សាទុកវគ្គសិក្សា :course_code ក្នុងបណ្ណសារ។ ប្រវត្តិសិក្សាទាំងអស់នៅដដែល។', ['course_code' => $course->course_code]));
    }

    public function restore(Request $request, Course $course): RedirectResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403);
        $this->courseService->restore($course, $request->user());

        return back()->with('success', __('បានស្ដារវគ្គសិក្សា :course_code វិញ។', ['course_code' => $course->course_code]));
    }
}
