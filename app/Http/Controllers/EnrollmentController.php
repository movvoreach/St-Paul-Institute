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

        $enrollments = $inScope(Enrollment::with(['student', 'course']))->latest('enrollment_date')->get();
        $courses = $inScope(Course::query())->orderBy('course_name')->get();
        // Name and code only: enough to pick a student to enroll.
        $students = Student::orderBy('first_name')->get(['student_id', 'student_code', 'first_name', 'last_name']);
        $classRooms = DB::table('class_rooms')->orderBy('room_code')->get(['class_room_id', 'room_code', 'room_name']);

        $enrolledStudentsMap = $inScope(Enrollment::select('course_id', 'student_id'))
            ->get()
            ->groupBy('course_id')
            ->map(fn ($items) => $items->pluck('student_id'));

        $needsTermReview = $scope === null ? app(EnrollmentTermService::class)->needsReview()->count() : 0;

        return view('enrollments.index', compact('enrollments', 'students', 'courses', 'classRooms', 'enrolledStudentsMap', 'needsTermReview'));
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

        $enrollment->delete();

        return back()->with('success', 'បានលុបការចុះឈ្មោះ។');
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
