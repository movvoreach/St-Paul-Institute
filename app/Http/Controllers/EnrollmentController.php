<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\EnrollmentTermService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Web admin enrollments.
 *  - Admins: every enrollment and course.
 *  - Teachers / course managers: only their own courses; they can enroll one
 *    student or a whole class into those courses, never into another teacher's.
 */
class EnrollmentController extends Controller
{
    use ScopesCourseAccess;

    public function index(Request $request)
    {
        $scope = $this->scopedCourseIds($request->user());
        $inScope = fn ($q) => $scope === null ? $q : $q->whereIn('course_id', $scope);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'course_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:studying,completed,dropped'],
            'semester_id' => ['nullable', 'integer'],
            'term' => ['nullable', 'in:missing'],
        ]);

        // Server-side pagination + filters (the list grows with every student x course).
        $enrollments = $inScope(Enrollment::with(['student:student_id,student_code,first_name,last_name,first_name_latin,last_name_latin', 'course:course_id,course_code,course_name', 'academicYear:academic_year_id,year_name', 'semester:semester_id,semester_name']))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas('student', fn ($s) => $s->where('student_code', 'like', "%{$term}%")
                ->orWhere('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('first_name_latin', 'like', "%{$term}%")->orWhere('last_name_latin', 'like', "%{$term}%")))
            ->when($filters['course_id'] ?? null, fn ($q, $id) => $q->where('course_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $st) => $q->where('status', $st))
            ->when($filters['semester_id'] ?? null, fn ($q, $id) => $q->where('semester_id', $id))
            ->when(($filters['term'] ?? null) === 'missing', fn ($q) => $q->where(fn ($w) => $w->whereNull('academic_year_id')->orWhereNull('semester_id')))
            ->latest('enrollment_date')->orderByDesc('enrollment_id')
            ->paginate(25)->withQueryString();
        $statusCounts = $inScope(Enrollment::query())->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $semesters = \App\Models\Semester::with('academicYear:academic_year_id,year_name')->orderByDesc('start_date')->get();
        $courses = $inScope(Course::query())->orderBy('course_name')->get(['course_id', 'course_code', 'course_name']);
        // Name and code only: enough to pick a student to enroll.
        $students = Student::notArchived()->orderBy('first_name')->get(['student_id', 'student_code', 'first_name', 'last_name']);
        $classRooms = DB::table('class_rooms')->orderBy('room_code')->get(['class_room_id', 'room_code', 'room_name']);

        $enrolledStudentsMap = $inScope(Enrollment::select('course_id', 'student_id'))
            ->get()
            ->groupBy('course_id')
            ->map(fn ($items) => $items->pluck('student_id'));

        $needsTermReview = $scope === null ? app(EnrollmentTermService::class)->needsReview()->count() : 0;

        return view('enrollments.index', compact('enrollments', 'students', 'courses', 'classRooms', 'enrolledStudentsMap', 'needsTermReview', 'filters', 'statusCounts', 'semesters'));
    }

    public function create()
    {
        return redirect()->route('enrollments.index');
    }

    /** Enroll one student. */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,student_id',
            'course_id' => 'required|exists:courses,course_id',
            'enrollment_date' => 'required|date',
            'status' => 'required|in:studying,completed,dropped',
            'note' => 'nullable|string|max:1000',
        ]);
        abort_unless($this->canOpenCourse($request->user(), (int) $validated['course_id']), 403, 'This is not one of your courses.');
        if ($blocked = $this->enrollmentBlocked((int) $validated['course_id'])) {
            return back()->withErrors(['course_id' => $blocked])->withInput();
        }

        $exists = Enrollment::where('student_id', $validated['student_id'])->where('course_id', $validated['course_id'])->exists();
        if ($exists) {
            return back()->withErrors(['student_id' => 'និស្សិតនេះបានចុះឈ្មោះក្នុងវគ្គសិក្សានេះរួចហើយ។ (Already enrolled.)'])->withInput();
        }

        // New enrollments are linked to the term that contains their enrollment date.
        Enrollment::create($validated + app(EnrollmentTermService::class)->termFor($validated['enrollment_date']));

        return back()->with('success', 'ការចុះឈ្មោះត្រូវបានបង្កើតដោយជោគជ័យ។');
    }

    /** Enroll every student of a class (class room) into one course; skips students already enrolled. */
    public function storeClass(Request $request)
    {
        $validated = $request->validate([
            'class_room_id' => 'required|integer|exists:class_rooms,class_room_id',
            'course_id' => 'required|integer|exists:courses,course_id',
            'enrollment_date' => 'required|date',
        ]);
        abort_unless($this->canOpenCourse($request->user(), (int) $validated['course_id']), 403, 'This is not one of your courses.');
        if ($blocked = $this->enrollmentBlocked((int) $validated['course_id'])) {
            return back()->withErrors(['course_id' => $blocked])->withInput();
        }

        $classStudents = Enrollment::where('class_room_id', $validated['class_room_id'])->distinct()->pluck('student_id');
        $already = Enrollment::where('course_id', $validated['course_id'])->whereIn('student_id', $classStudents)->pluck('student_id');
        $new = $classStudents->diff($already)->values();

        $term = app(EnrollmentTermService::class)->termFor($validated['enrollment_date']);
        DB::transaction(function () use ($new, $validated, $term) {
            foreach ($new as $studentId) {
                Enrollment::create([
                    'student_id' => $studentId,
                    'course_id' => $validated['course_id'],
                    'class_room_id' => $validated['class_room_id'],
                    'enrollment_date' => $validated['enrollment_date'],
                    'status' => 'studying',
                ] + $term);
            }
        });

        if ($classStudents->isEmpty()) {
            return back()->withErrors(['class_room_id' => 'ថ្នាក់នេះមិនទាន់មាននិស្សិតទេ។ (This class has no students yet.)']);
        }

        return back()->with('success', "បានចុះឈ្មោះនិស្សិត {$new->count()} នាក់ ({$already->count()} នាក់បានចុះឈ្មោះរួចហើយ)។");
    }

    public function show(Enrollment $enrollment)
    {
        return redirect()->route('enrollments.index');
    }

    public function edit(Enrollment $enrollment)
    {
        return redirect()->route('enrollments.index');
    }

    public function update(Request $request, Enrollment $enrollment)
    {
        abort_unless($this->canOpenCourse($request->user(), (int) $enrollment->course_id), 403);

        $validated = $request->validate([
            'status' => 'required|in:studying,completed,dropped',
            'note' => 'nullable|string|max:1000',
        ]);
        $enrollment->update($validated);

        return back()->with('success', 'បានកែប្រែការចុះឈ្មោះ។');
    }

    public function destroy(Request $request, Enrollment $enrollment)
    {
        abort_unless($this->canOpenCourse($request->user(), (int) $enrollment->course_id), 403);

        // Academic history is never deleted: such an enrollment can only be marked as dropped.
        if ($history = $this->historyOf($enrollment)) {
            return back()->withErrors(['enrollment' => 'មិនអាចលុបបានទេ ព្រោះមានប្រវត្តិសិក្សា ('.implode(', ', $history).')។ សូមប្ដូរស្ថានភាពទៅ «បោះបង់» ជំនួសវិញ។ (Has academic history; mark it as dropped instead.)']);
        }
        \App\Models\AuditLog::record('enrollment.deleted', $enrollment, "Deleted enrollment #{$enrollment->enrollment_id} (no academic history)", $enrollment->only(['student_id', 'course_id', 'enrollment_date', 'status']), null, $request->user());
        $enrollment->delete();

        return back()->with('success', 'បានលុបការចុះឈ្មោះ។');
    }

    /** Labels of the academic records tied to this enrollment (empty = safe to delete). */
    private function historyOf(Enrollment $e): array
    {
        $history = [];
        if ($e->status === 'completed') {
            $history[] = 'completed';
        }
        if ($e->isFinalized()) {
            $history[] = 'final result';
        }
        if (DB::table('attendances')->where('course_id', $e->course_id)->where('student_id', $e->student_id)->exists()) {
            $history[] = 'attendance';
        }
        if (DB::table('certificates')->where('enrollment_id', $e->enrollment_id)->exists()) {
            $history[] = 'certificate';
        }
        $userId = $e->student?->email ? \App\Models\User::where('email', $e->student->email)->value('id') : null;
        if ($userId) {
            if (DB::table('homework_submissions')->join('homeworks', 'homeworks.id', '=', 'homework_submissions.homework_id')
                ->where('homeworks.course_id', $e->course_id)->where('homework_submissions.user_id', $userId)->exists()) {
                $history[] = 'homework';
            }
            if (DB::table('quiz_attempts')->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
                ->where('quizzes.course_id', $e->course_id)->where('quiz_attempts.user_id', $userId)->exists()) {
                $history[] = 'quiz attempts';
            }
        }

        return $history;
    }

    /** Students can only join an approved course that is not archived. */
    private function enrollmentBlocked(int $courseId): ?string
    {
        $course = \App\Models\Course::find($courseId);
        if ($course?->isArchived()) {
            return 'វគ្គសិក្សានេះនៅក្នុងបណ្ណសារ — មិនអាចចុះឈ្មោះបានទេ។ (This course is archived.)';
        }
        if ($course && ! $course->isApproved()) {
            return 'វគ្គសិក្សានេះមិនទាន់ត្រូវបានអនុម័តទេ — មិនអាចចុះឈ្មោះនិស្សិតបានទេ។ (Course not approved yet.)';
        }

        return null;
    }
}
