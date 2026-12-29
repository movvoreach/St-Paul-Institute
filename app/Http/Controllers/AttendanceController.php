<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Web admin: daily roll call per course (same data as the teacher app).
 * Viewing needs `students.view`; saving also needs the course to be one the
 * user manages (admins: every course, teachers: their own).
 */
class AttendanceController extends Controller
{
    use ScopesCourseAccess;

    public function index(Request $request)
    {
        $request->validate([
            'course_id' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $user = $request->user();
        $courses = $this->visibleCourses($request);
        // Default: the course with the most recent roll call (else the first one).
        $latest = Attendance::whereIn('course_id', $courses->pluck('course_id'))->orderByDesc('attended_on')->value('course_id');
        $course = $courses->firstWhere('course_id', $request->integer('course_id'))
            ?? $courses->firstWhere('course_id', $latest)
            ?? $courses->first();
        $date = $request->input('date', today()->toDateString());

        $roster = collect();
        $counts = $this->countStatuses(collect());
        $history = collect();
        if ($course) {
            $students = $this->rosterFor($course);
            $saved = Attendance::where('course_id', $course->course_id)->whereDate('attended_on', $date)->pluck('status', 'student_id');
            $rates = $this->studentRates($course);
            $roster = $students->map(fn (Student $s) => [
                'id' => $s->student_id,
                'code' => $s->student_code,
                'name' => trim(($s->first_name_latin ?? '').' '.($s->last_name_latin ?? '')) ?: trim($s->first_name.' '.$s->last_name),
                'name_kh' => trim($s->first_name.' '.$s->last_name),
                'status' => $saved[$s->student_id] ?? 'unrecorded',
                'rate' => $rates[$s->student_id] ?? null,
            ]);
            $counts = $this->countStatuses($roster->pluck('status'));
            $history = $this->recentDays($course, $students->count());
        }

        return view('attendances.index', [
            'courses' => $courses,
            'course' => $course,
            'date' => $date,
            'roster' => $roster,
            'counts' => $counts,
            'history' => $history,
            'canEdit' => $course && $this->canManageCourse($user, $course->course_id),
            'isSaved' => $roster->contains(fn ($r) => $r['status'] !== 'unrecorded'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,course_id'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status' => ['required', 'array', 'max:500'],
            'status.*' => ['required', Rule::in([...Attendance::STATUSES, 'unrecorded'])],
        ]);
        abort_unless($this->canManageCourse($request->user(), (int) $data['course_id']), 403, 'This is not one of your classes.');
        $course = Course::findOrFail($data['course_id']);

        $enrolled = $this->rosterFor($course)->pluck('student_id')->map(fn ($id) => (int) $id);
        $records = collect($data['status'])->mapWithKeys(fn ($status, $id) => [(int) $id => $status]);
        abort_if($records->keys()->diff($enrolled)->isNotEmpty(), 422, 'Some students are not enrolled in this class.');

        DB::transaction(function () use ($records, $course, $data, $request) {
            foreach ($records as $studentId => $status) {
                $existing = Attendance::where('course_id', $course->course_id)->where('student_id', $studentId)
                    ->whereDate('attended_on', $data['date'])->first();
                if ($status === 'unrecorded') {
                    $existing?->delete();
                } elseif ($existing) {
                    $existing->update(['status' => $status, 'recorded_by' => $request->user()->id]);
                } else {
                    Attendance::create(['course_id' => $course->course_id, 'student_id' => $studentId, 'attended_on' => $data['date'],
                        'status' => $status, 'recorded_by' => $request->user()->id]);
                }
            }
        });

        $saved = $records->filter(fn ($s) => $s !== 'unrecorded')->count();

        return redirect()->route('attendances.index', ['course_id' => $course->course_id, 'date' => $data['date']])
            ->with('success', __('បានរក្សាទុកវត្តមានសិស្ស :saved នាក់ សម្រាប់ថ្ងៃ ', ['saved' => $saved]).Carbon::parse($data['date'])->format('d/m/Y').__('។'));
    }

    // ---------------------------------------------------------------------

    /** Courses this user may see: managed ones for staff, every course for admins / support. */
    private function visibleCourses(Request $request): Collection
    {
        $ids = $this->isStaff($request->user()) ? $this->managedCourseIds($request->user()) : null;

        return Course::query()
            ->whereIn('course_id', Enrollment::select('course_id'))
            ->when($ids !== null, fn ($q) => $q->whereIn('course_id', $ids))
            ->orderBy('course_code')
            ->get(['course_id', 'course_code', 'course_name']);
    }

    private function rosterFor(Course $course): Collection
    {
        $ids = Enrollment::where('course_id', $course->course_id)->pluck('student_id')->unique();

        return Student::whereIn('student_id', $ids)->orderBy('first_name_latin')->orderBy('first_name')->get();
    }

    /** Attendance rate (present + late) per student for this course, in %. */
    private function studentRates(Course $course): array
    {
        return Attendance::where('course_id', $course->course_id)
            ->select('student_id', DB::raw("sum(case when status in ('present','late') then 1 else 0 end) as attended"), DB::raw('count(*) as total'))
            ->groupBy('student_id')->get()
            ->mapWithKeys(fn ($r) => [$r->student_id => $r->total ? (int) round($r->attended / $r->total * 100) : null])
            ->all();
    }

    /** Last 10 recorded days for the course. */
    private function recentDays(Course $course, int $classSize): Collection
    {
        return Attendance::where('course_id', $course->course_id)
            ->select(DB::raw('date(attended_on) as day'),
                DB::raw("sum(case when status = 'present' then 1 else 0 end) as present"),
                DB::raw("sum(case when status = 'late' then 1 else 0 end) as late"),
                DB::raw("sum(case when status = 'absent' then 1 else 0 end) as absent"),
                DB::raw('count(*) as recorded'))
            ->groupBy('day')->orderByDesc('day')->limit(10)->get()
            ->map(fn ($r) => [
                'day' => $r->day,
                'present' => (int) $r->present, 'late' => (int) $r->late, 'absent' => (int) $r->absent,
                'rate' => $r->recorded ? (int) round(($r->present + $r->late) / max($r->recorded, 1) * 100) : 0,
                'size' => $classSize,
            ]);
    }

    private function countStatuses(Collection $statuses): array
    {
        $c = fn ($s) => $statuses->filter(fn ($x) => $x === $s)->count();
        $recorded = $statuses->count() - $c('unrecorded');

        return [
            'present' => $c('present'), 'absent' => $c('absent'), 'late' => $c('late'), 'excused' => $c('excused'),
            'unrecorded' => $c('unrecorded'), 'total' => $statuses->count(),
            'rate' => $recorded ? (int) round(($c('present') + $c('late')) / $recorded * 100) : null,
        ];
    }
}
