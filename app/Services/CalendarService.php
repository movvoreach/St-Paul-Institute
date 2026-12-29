<?php

namespace App\Services;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Models\AcademicYear;
use App\Models\Event;
use App\Models\Homework;
use App\Models\Quiz;
use App\Models\Semester;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The academic calendar for one person, built from real records:
 *  - events (university events, exams, holidays, notices, semester schedule items)
 *  - assignment and quiz deadlines (homeworks.due_at, quizzes.due_at) of their courses
 *  - semester periods (semesters table)
 *
 * Who sees what:
 *  - calendar managers (admins): everything
 *  - everyone else: events for everyone, events for their group (students / staff),
 *    and course events + deadlines only for their own courses
 *    (teachers: assigned courses; students: enrolled courses).
 */
class CalendarService
{
    use ScopesCourseAccess;

    public const FILTER_TYPES = ['semester', 'exam', 'holiday', 'academic', 'event', 'deadline', 'term'];

    /** null = every course */
    public function courseIdsForUser(User $user): ?Collection
    {
        if ($this->isManager($user)) {
            return null;
        }
        if ($this->isStaff($user)) {
            return $this->managedCourseIds($user);
        }
        if ($user->isStaff()) { // support / reviewer: school-wide view
            return null;
        }

        return $this->activeEnrolledCourseIds($user);
    }

    public function isManager(User $user): bool
    {
        return $user->hasPermission('calendar.manage');
    }

    /** Events this person may see. */
    public function visibleEvents(?User $user): Builder
    {
        $query = Event::query();
        if (! $user) {
            return $query->where('audience', 'all')->whereNull('course_id');
        }
        if ($this->isManager($user)) {
            return $query;
        }

        $group = $user->isStaff() ? 'staff' : 'students';
        $courses = $this->courseIdsForUser($user);

        return $query->whereIn('audience', ['all', $group])
            ->where(fn ($q) => $q->whereNull('course_id')
                ->when($courses === null, fn ($w) => $w->orWhereNotNull('course_id'))
                ->when($courses !== null && $courses->isNotEmpty(), fn ($w) => $w->orWhereIn('course_id', $courses)));
    }

    public function canSeeEvent(?User $user, Event $event): bool
    {
        return $this->visibleEvents($user)->whereKey($event->getKey())->exists();
    }

    /**
     * Calendar items between two dates.
     *
     * @param  array{academic_year_id?:int,semester_id?:int,type?:string,course_id?:int}  $filters
     * @return Collection<int, array>
     */
    public function items(?User $user, CarbonInterface $from, CarbonInterface $to, array $filters = []): Collection
    {
        [$from, $to] = $this->narrow($from, $to, $filters);
        if ($from->gt($to)) {
            return collect();
        }
        $type = $filters['type'] ?? null;
        $courseId = $filters['course_id'] ?? null;
        $items = collect();

        if (! $type || isset(Event::TYPES[$type])) {
            $events = $this->visibleEvents($user)->with(['course:course_id,course_code,course_name', 'semester.academicYear', 'academicYear'])
                ->where('starts_at', '<=', $to)
                ->where(fn ($q) => $q->where('starts_at', '>=', $from)->orWhere('ends_at', '>=', $from))
                ->when($type, fn ($q) => $q->where('event_type', $type))
                ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
                ->when($filters['semester_id'] ?? null, fn ($q, $id) => $q->where(fn ($w) => $w->where('semester_id', $id)->orWhereNull('semester_id')))
                ->orderBy('starts_at')->get()->toBase();
            $items = $items->merge($events->map(fn (Event $e) => $this->eventItem($e)));
        }

        if ($user && (! $type || $type === 'deadline')) {
            $items = $items->merge($this->deadlines($user, $from, $to, $courseId));
        }

        if (! $type || $type === 'term') {
            $items = $items->merge($this->terms($from, $to, $filters));
        }

        return $items->sortBy('start')->values();
    }

    /** The next items from now (for the "upcoming" list and reminders). */
    public function upcoming(?User $user, int $days = 30, int $limit = 10): Collection
    {
        return $this->items($user, now(), now()->addDays($days))
            ->reject(fn ($i) => $i['type'] === 'term')
            ->filter(fn ($i) => Carbon::parse($i['end'] ?? $i['start'])->gte(now()))
            ->take($limit)->values();
    }

    public function eventItem(Event $e): array
    {
        $info = $e->typeInfo();

        return [
            'id' => 'event-'.$e->id,
            'source' => 'event',
            'source_id' => $e->id,
            'type' => $e->event_type ?: 'event',
            'type_label' => __($info['label']),
            'title' => $e->title,
            'title_kh' => $e->title_kh,
            'start' => $e->all_day ? $e->starts_at?->toDateString() : $e->starts_at?->toIso8601String(),
            'end' => $e->ends_at
                ? ($e->all_day ? $e->ends_at->copy()->addDay()->toDateString() : $e->ends_at->toIso8601String())
                : null,
            'all_day' => (bool) $e->all_day,
            'color' => $info['color'],
            'icon' => $info['icon'],
            'location' => $e->location,
            'description' => $e->description,
            'audience' => $e->audience,
            'course' => $e->course ? ['id' => $e->course->course_id, 'code' => $e->course->course_code, 'name' => $e->course->course_name] : null,
            'semester' => $e->semester?->label,
            'academic_year' => $e->academicYear?->year_name,
            'url' => route('calendar.events.show', $e),
            'portal' => '/student/calendar?item=event-'.$e->id,
        ];
    }

    private function deadlines(User $user, CarbonInterface $from, CarbonInterface $to, ?int $courseId): Collection
    {
        $courses = $this->courseIdsForUser($user);
        if ($courses !== null && $courses->isEmpty()) {
            return collect();
        }
        $staff = $user->isStaff();
        $scope = fn ($q) => $q->whereNotNull('due_at')->whereBetween('due_at', [$from, $to])
            ->when(! $staff, fn ($w) => $w->where('is_published', true))
            ->when($courses !== null, fn ($w) => $w->whereIn('course_id', $courses))
            ->when($courseId, fn ($w) => $w->where('course_id', $courseId))
            ->with('course:course_id,course_code,course_name');

        $color = Event::DERIVED_TYPES['deadline']['color'];
        $row = fn (string $kind, $m, string $label, ?string $url, string $portal) => [
            'id' => $kind.'-'.$m->id,
            'source' => $kind,
            'source_id' => $m->id,
            'type' => 'deadline',
            'type_label' => $label,
            'title' => ($kind === 'quiz' ? 'Quiz: ' : 'Assignment: ').$m->title,
            'title_kh' => $m->title_kh,
            'start' => $m->due_at->toIso8601String(),
            'end' => null,
            'all_day' => false,
            'color' => $kind === 'quiz' ? '#db2777' : $color,
            'icon' => $kind === 'quiz' ? 'fa-question-circle' : 'fa-tasks',
            'location' => null,
            'description' => $kind === 'homework' ? \Illuminate\Support\Str::limit((string) $m->instructions, 300) : \Illuminate\Support\Str::limit((string) $m->description, 300),
            'audience' => 'course',
            'course' => $m->course ? ['id' => $m->course->course_id, 'code' => $m->course->course_code, 'name' => $m->course->course_name] : null,
            'semester' => null,
            'academic_year' => null,
            'url' => $url,
            'portal' => $portal,
        ];

        return Homework::query()->where($scope)->get()->toBase()
            ->map(fn ($h) => $row('homework', $h, __('ថ្ងៃផុតកំណត់កិច្ចការ'), route('assignments.index', ['course_id' => $h->course_id]), '/student/homework/'.$h->id))
            ->merge(Quiz::query()->where($scope)->get()->toBase()
                ->map(fn ($q) => $row('quiz', $q, __('ថ្ងៃផុតកំណត់តេស្ត'), route('exams.show', $q), '/student/quiz/'.$q->id)));
    }

    private function terms(CarbonInterface $from, CarbonInterface $to, array $filters): Collection
    {
        return Semester::with('academicYear')
            ->where('start_date', '<=', $to->toDateString())->where('end_date', '>=', $from->toDateString())
            ->when($filters['academic_year_id'] ?? null, fn ($q, $id) => $q->where('academic_year_id', $id))
            ->when($filters['semester_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->get()->toBase()
            ->map(fn (Semester $s) => [
                'id' => 'term-'.$s->semester_id,
                'source' => 'semester',
                'source_id' => $s->semester_id,
                'type' => 'term',
                'type_label' => __('រយៈពេលឆមាស'),
                'title' => $s->label,
                'title_kh' => null,
                'start' => $s->start_date->toDateString(),
                'end' => $s->end_date->copy()->addDay()->toDateString(),
                'all_day' => true,
                'color' => Event::DERIVED_TYPES['term']['color'],
                'icon' => 'fa-columns',
                'location' => null,
                'description' => null,
                'audience' => 'all',
                'course' => null,
                'semester' => $s->label,
                'academic_year' => $s->academicYear?->year_name,
                'url' => route('semesters.index', ['academic_year_id' => $s->academic_year_id]),
                'portal' => null,
            ]);
    }

    /** Year / semester filters limit the date window to that year or semester. */
    private function narrow(CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        $from = Carbon::parse($from);
        $to = Carbon::parse($to);
        if ($id = $filters['semester_id'] ?? null) {
            $s = Semester::find($id);
            if ($s) {
                $from = $from->max($s->start_date->copy()->startOfDay());
                $to = $to->min($s->end_date->copy()->endOfDay());
            }
        } elseif ($id = $filters['academic_year_id'] ?? null) {
            $y = AcademicYear::find($id);
            if ($y && $y->start_date && $y->end_date) {
                $from = $from->max(Carbon::parse($y->start_date)->startOfDay());
                $to = $to->min(Carbon::parse($y->end_date)->endOfDay());
            }
        }

        return [$from, $to];
    }
}
