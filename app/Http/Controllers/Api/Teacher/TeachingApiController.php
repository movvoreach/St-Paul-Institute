<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Student;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

/**
 * Classroom tools for teachers: the classes they teach, daily roll call,
 * homework grading and attendance statistics. Everything is scoped to the
 * courses the signed-in teacher manages (admins see every course).
 */
class TeachingApiController extends Controller
{
    use ScopesCourseAccess;

    /** Courses the user teaches, with enrolment counts and today's attendance state. */
    public function getClasses(Request $request): JsonResponse
    {
        $today = today()->toDateString();
        $courses = $this->teachingCourses($request)->load('category');
        $counts = $this->enrolmentCounts($courses->pluck('course_id'));
        $takenToday = Attendance::whereIn('course_id', $courses->pluck('course_id'))
            ->whereDate('attended_on', $today)->distinct()->pluck('course_id')->map(fn ($id) => (int) $id);
        $rooms = $this->roomNames($courses->pluck('course_id'));
        $latestLessons = ContentLesson::whereIn('course_id', $courses->pluck('course_id'))
            ->orderByDesc('module_number')->get()->unique('course_id')->keyBy('course_id');

        $classes = $courses->map(fn (Course $c) => [
            'id' => $c->course_id,
            'course_id' => $c->course_id,
            'class_code' => $c->course_code,
            'subject_name' => $c->course_name,
            'category' => $c->category?->category_name,
            'room' => $rooms[$c->course_id] ?? 'Room TBA',
            'schedule_time' => $takenToday->contains($c->course_id) ? 'Roll call done today' : 'Roll call pending',
            'students_count' => (int) ($counts[$c->course_id] ?? 0),
            'status' => $takenToday->contains($c->course_id) ? 'Done' : 'Upcoming',
            'lesson_title' => $latestLessons[$c->course_id]->title ?? ($c->description ? str($c->description)->limit(60)->toString() : 'No lessons yet'),
            'attendance_taken' => $takenToday->contains($c->course_id),
            'thumbnail_url' => $c->thumbnail_url,
        ])->values();

        return response()->json(['data' => $classes]);
    }

    /** Roster for one course on one day (default today) with any saved statuses. */
    public function getAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'course_id' => ['nullable', 'integer'],
            'class_code' => ['nullable', 'string', 'max:30'],
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $course = $this->resolveCourse($request);
        $date = $request->input('date', today()->toDateString());

        $students = $this->rosterFor($course);
        $saved = Attendance::where('course_id', $course->course_id)->whereDate('attended_on', $date)
            ->pluck('status', 'student_id');

        $roster = $students->map(fn (Student $s) => [
            'student_id' => $s->student_id,
            'student_code' => $s->student_code,
            'name' => $this->studentName($s),
            'name_kh' => trim($s->first_name.' '.$s->last_name),
            'avatar' => $this->avatar($this->studentName($s)),
            'status' => $saved[$s->student_id] ?? 'unrecorded',
        ])->values();

        return response()->json([
            'course_id' => $course->course_id,
            'class_code' => $course->course_code,
            'lesson_name' => $course->course_name,
            'lesson_time' => Carbon::parse($date)->format('D, d M Y'),
            'date' => $date,
            'is_saved' => $saved->isNotEmpty(),
            'counts' => $this->countStatuses($roster->pluck('status')),
            'data' => $roster,
        ]);
    }

    /** Save the roll call for a course/day. Re-saving the same day overwrites it. */
    public function updateAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'course_id' => ['nullable', 'integer'],
            'class_code' => ['nullable', 'string', 'max:30'],
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'records' => ['required', 'array', 'min:1', 'max:500'],
            'records.*.student_id' => ['required', 'integer', 'distinct'],
            'records.*.status' => ['required', Rule::in([...Attendance::STATUSES, 'unrecorded'])],
        ]);
        $course = $this->resolveCourse($request);
        $date = $request->input('date', today()->toDateString());

        $enrolled = $this->rosterFor($course)->pluck('student_id')->map(fn ($id) => (int) $id);
        $records = collect($request->input('records'));
        $unknown = $records->pluck('student_id')->map(fn ($id) => (int) $id)->diff($enrolled);
        if ($unknown->isNotEmpty()) {
            return response()->json([
                'message' => 'Some students are not enrolled in this class.',
                'errors' => ['records' => ['Unknown student ids: '.$unknown->implode(', ')]],
            ], 422);
        }

        DB::transaction(function () use ($records, $course, $date, $request) {
            foreach ($records as $r) {
                // Match on the calendar day: the date column is stored with a time part.
                $existing = Attendance::where('course_id', $course->course_id)
                    ->where('student_id', (int) $r['student_id'])
                    ->whereDate('attended_on', $date)
                    ->first();

                if ($r['status'] === 'unrecorded') {
                    $existing?->delete();
                } elseif ($existing) {
                    $existing->update(['status' => $r['status'], 'recorded_by' => $request->user()->id]);
                } else {
                    Attendance::create([
                        'course_id' => $course->course_id,
                        'student_id' => (int) $r['student_id'],
                        'attended_on' => $date,
                        'status' => $r['status'],
                        'recorded_by' => $request->user()->id,
                    ]);
                }
            }
        });

        $statuses = Attendance::where('course_id', $course->course_id)->whereDate('attended_on', $date)->pluck('status');

        return response()->json([
            'message' => 'Attendance saved.',
            'synced_at' => now()->toIso8601String(),
            'date' => $date,
            'counts' => $this->countStatuses($statuses->pad($enrolled->count(), 'unrecorded')),
        ]);
    }

    /** Recent homework in the teacher's courses, with submissions to grade. */
    public function getAssignments(Request $request): JsonResponse
    {
        $courseIds = $this->teachingCourses($request)->pluck('course_id');
        $counts = $this->enrolmentCounts($courseIds);

        $assignments = Homework::with(['course', 'submissions.user'])
            ->whereIn('course_id', $courseIds)
            ->latest('due_at')->limit(20)->get()
            ->map(function (Homework $h) use ($counts) {
                $total = (int) ($counts[$h->course_id] ?? 0);
                $subs = $h->submissions->sortByDesc('submitted_at')->values();
                $name = fn ($s) => $s->user?->name ?: 'Student';

                return [
                    'id' => $h->id,
                    'title' => $h->title,
                    'title_kh' => $h->title_kh,
                    'course' => $h->course?->course_name ?? '',
                    'class_code' => $h->course?->course_code ?? '',
                    'due_date' => optional($h->due_at)->toDateString(),
                    'max_points' => $h->max_points ?? 100,
                    'submission_rate' => $total ? (int) min(100, round($subs->count() / $total * 100)) : 0,
                    'total_students' => max($total, $subs->count()),
                    'submitted_count' => $subs->count(),
                    'graded_count' => $subs->where('status', 'graded')->count(),
                    'avatars' => $subs->take(3)->map(fn ($s) => $this->avatar($name($s)))->values(),
                    'submissions' => $subs->map(fn ($s) => [
                        'id' => $s->id,
                        'student_name' => $name($s),
                        'student_avatar' => $this->avatar($name($s)),
                        'status' => $s->status === 'graded' ? 'Graded' : ($s->status === 'late' ? 'Submitted late' : 'Submitted for grading'),
                        'is_graded' => $s->status === 'graded',
                        'grade' => $s->grade,
                        'feedback' => $s->feedback ?? '',
                        'submitted_at' => optional($s->submitted_at)->diffForHumans() ?? '',
                        'answer_text' => $s->answer_text ?? '',
                        'file_url' => $s->file_path ? URL::temporarySignedRoute('api.homework.submission.file', now()->addMinutes(30), ['id' => $s->id]) : '',
                    ])->values(),
                ];
            });

        return response()->json(['data' => $assignments]);
    }

    /** Save a grade and feedback for a homework submission in one of the teacher's courses. */
    public function gradeSubmission(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'submission_id' => 'required|integer|exists:homework_submissions,id',
            'grade' => 'required|numeric|min:0|max:1000',
            'feedback' => 'nullable|string|max:5000',
        ]);

        $submission = HomeworkSubmission::with('homework')->findOrFail($validated['submission_id']);
        abort_unless($submission->homework && $this->canManageCourse($request->user(), (int) $submission->homework->course_id), 403,
            'You can only grade homework in your own classes.');

        $max = $submission->homework->max_points ?? 100;
        if ($validated['grade'] > $max) {
            return response()->json([
                'message' => "The grade cannot be more than {$max} points.",
                'errors' => ['grade' => ["The grade cannot be more than {$max} points."]],
            ], 422);
        }

        $submission->update([
            'grade' => (int) round($validated['grade']),
            'feedback' => $validated['feedback'] ?? '',
            'status' => 'graded',
            'graded_at' => now(),
        ]);

        return response()->json([
            'message' => 'Grade saved and published to the student.',
            'data' => [
                'submission_id' => $submission->id,
                'grade' => $submission->grade,
                'feedback' => $submission->feedback,
                'graded_at' => $submission->graded_at->toIso8601String(),
            ],
        ]);
    }

    /** Presence rate across the teacher's courses for the last 8 weeks. */
    public function getStatistics(Request $request): JsonResponse
    {
        $courses = $this->teachingCourses($request);
        $selected = $request->filled('course_id')
            ? $courses->firstWhere('course_id', (int) $request->input('course_id'))
            : null;
        $ids = $selected ? collect([$selected->course_id]) : $courses->pluck('course_id');

        $weekStart = CarbonImmutable::now()->startOfWeek();
        $from = $weekStart->subWeeks(7);
        $rows = Attendance::whereIn('course_id', $ids)
            ->whereDate('attended_on', '>=', $from->toDateString())
            ->get(['attended_on', 'status']);

        $rate = fn (Collection $c) => $c->isEmpty() ? null
            : round($c->whereIn('status', ['present', 'late'])->count() / $c->count() * 100, 1);

        $weeks = collect(range(0, 7))->map(function ($i) use ($from, $rows, $rate, $weekStart) {
            $start = $from->addWeeks($i);
            $inWeek = $rows->filter(fn ($r) => $r->attended_on->between($start, $start->endOfWeek()));

            return [
                'week' => 'W'.($i + 1),
                'week_start' => $start->toDateString(),
                'percentage' => (int) round($rate($inWeek) ?? 0),
                'has_data' => $inWeek->isNotEmpty(),
                'is_active' => $start->equalTo($weekStart),
            ];
        });

        $recent = $rows->filter(fn ($r) => $r->attended_on->gte($weekStart->subWeeks(3)));
        $previous = $rows->filter(fn ($r) => $r->attended_on->lt($weekStart->subWeeks(3)));
        $now = $rate($recent);
        $before = $rate($previous);
        $trend = $now !== null && $before !== null ? round($now - $before, 2) : null;

        $first = $selected ?? $courses->first();

        return response()->json(['data' => [
            'overall_presence' => $rate($rows) ?? 0,
            'trend_change' => $trend === null ? '–' : sprintf('%+.2f%%', $trend),
            'records_count' => $rows->count(),
            'students_count' => (int) $this->enrolmentCounts($ids)->sum(),
            'classes_count' => $courses->count(),
            'selected_class' => $first ? [
                'id' => $first->course_id,
                'code' => $first->course_code,
                'name' => $selected ? $first->course_name : 'All my classes',
                'class_group' => $selected ? $first->course_code : $courses->count().' classes',
            ] : null,
            'weekly_attendance' => $weeks,
        ]]);
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function teachingCourses(Request $request): Collection
    {
        $ids = $this->managedCourseIds($request->user());

        return Course::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('course_id', $ids))
            ->orderBy('course_code')
            ->get();
    }

    /** Finds the course by id or code and checks the teacher may use it. */
    private function resolveCourse(Request $request): Course
    {
        $course = $request->filled('course_id')
            ? Course::find($request->integer('course_id'))
            : ($request->filled('class_code') ? Course::where('course_code', $request->input('class_code'))->first() : null);

        abort_if(! $course, 404, 'Class not found. Choose one of your classes.');
        abort_unless($this->canManageCourse($request->user(), $course->course_id), 403, 'This is not one of your classes.');

        return $course;
    }

    private function rosterFor(Course $course): Collection
    {
        $ids = Enrollment::where('course_id', $course->course_id)->pluck('student_id')->unique();

        return Student::whereIn('student_id', $ids)->orderBy('first_name_latin')->orderBy('first_name')->get();
    }

    private function enrolmentCounts(Collection $courseIds): Collection
    {
        return Enrollment::whereIn('course_id', $courseIds)
            ->select('course_id', DB::raw('count(distinct student_id) as total'))
            ->groupBy('course_id')->pluck('total', 'course_id');
    }

    /** Most common classroom name per course, from enrolments. */
    private function roomNames(Collection $courseIds): array
    {
        return DB::table('enrollments')
            ->join('class_rooms', 'class_rooms.class_room_id', '=', 'enrollments.class_room_id')
            ->whereIn('enrollments.course_id', $courseIds)
            ->select('enrollments.course_id', 'class_rooms.room_name', 'class_rooms.room_code', DB::raw('count(*) as n'))
            ->groupBy('enrollments.course_id', 'class_rooms.room_name', 'class_rooms.room_code')
            ->orderByDesc('n')->get()
            ->unique('course_id')
            ->mapWithKeys(fn ($r) => [$r->course_id => $r->room_name ?: $r->room_code])
            ->all();
    }

    private function countStatuses(Collection $statuses): array
    {
        return [
            'present' => $statuses->filter(fn ($s) => $s === 'present')->count(),
            'absent' => $statuses->filter(fn ($s) => $s === 'absent')->count(),
            'late' => $statuses->filter(fn ($s) => $s === 'late')->count(),
            'excused' => $statuses->filter(fn ($s) => $s === 'excused')->count(),
            'unrecorded' => $statuses->filter(fn ($s) => $s === 'unrecorded')->count(),
            'total' => $statuses->count(),
        ];
    }

    private function studentName(Student $s): string
    {
        $latin = trim(($s->first_name_latin ?? '').' '.($s->last_name_latin ?? ''));

        return $latin ?: trim($s->first_name.' '.$s->last_name);
    }

    private function avatar(string $name): string
    {
        return 'https://ui-avatars.com/api/?background=2563EB&color=fff&name='.urlencode($name ?: '?');
    }
}
