<?php

namespace App\Http\Controllers\Api\Event;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Event;
use App\Models\Semester;
use App\Services\CalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Personal academic calendar for the student website / mobile app:
 * events meant for the user + their own courses' assignment and quiz deadlines + semester periods.
 */
class CalendarApiController extends Controller
{
    public function __construct(private readonly CalendarService $calendar) {}

    /** GET /api/calendar?start=2026-12-01&end=2026-12-31&type=&semester_id=&academic_year_id=&course_id= */
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
            'type' => ['nullable', 'in:'.implode(',', CalendarService::FILTER_TYPES)],
            'academic_year_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
            'course_id' => ['nullable', 'integer'],
        ]);
        abort_unless($request->user()->hasPermission('calendar.view'), 403);

        $from = isset($v['start']) ? Carbon::parse($v['start'])->startOfDay() : now()->startOfMonth();
        $to = isset($v['end']) ? Carbon::parse($v['end'])->endOfDay() : $from->copy()->endOfMonth();
        if ($from->diffInDays($to) > 400) {
            $to = $from->copy()->addDays(400);
        }

        $items = $this->calendar->items($request->user(), $from, $to, array_filter([
            'type' => $v['type'] ?? null,
            'academic_year_id' => $v['academic_year_id'] ?? null,
            'semester_id' => $v['semester_id'] ?? null,
            'course_id' => $v['course_id'] ?? null,
        ]));

        return response()->json([
            'data' => $items->map(fn ($i) => collect($i)->except('url')->all())->values(),
            'meta' => ['start' => $from->toDateString(), 'end' => $to->toDateString(), 'count' => $items->count()],
        ]);
    }

    /** GET /api/calendar/upcoming?days=30 */
    public function upcoming(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('calendar.view'), 403);
        $days = min(120, max(1, $request->integer('days', 30)));

        return response()->json([
            'data' => $this->calendar->upcoming($request->user(), $days, 20)->map(fn ($i) => collect($i)->except('url')->all())->values(),
        ]);
    }

    /** GET /api/calendar/filters — years, semesters, the user's courses, the types and the current semester. */
    public function filters(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('calendar.view'), 403);
        $ids = $this->calendar->courseIdsForUser($request->user());
        $current = Semester::with('academicYear')->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->first();

        return response()->json([
            'years' => AcademicYear::with('semesters')->orderByDesc('start_date')->get()->map(fn ($y) => [
                'id' => $y->academic_year_id,
                'name' => $y->year_name,
                'is_active' => (bool) $y->is_active,
                'semesters' => $y->semesters->map(fn ($s) => [
                    'id' => $s->semester_id, 'name' => $s->semester_name,
                    'start' => $s->start_date->toDateString(), 'end' => $s->end_date->toDateString(),
                ]),
            ]),
            'courses' => Course::query()->notArchived()
                ->when($ids !== null, fn ($q) => $q->whereIn('course_id', $ids))
                ->orderBy('course_code')->get(['course_id', 'course_code', 'course_name'])
                ->map(fn ($c) => ['id' => $c->course_id, 'code' => $c->course_code, 'name' => $c->course_name]),
            'types' => collect(Event::TYPES + Event::DERIVED_TYPES)->map(fn ($t, $k) => ['key' => $k, 'label' => $t['label'], 'en' => $t['en'], 'color' => $t['color']])->values(),
            'current_semester' => $current ? [
                'id' => $current->semester_id, 'label' => $current->label,
                'start' => $current->start_date->toDateString(), 'end' => $current->end_date->toDateString(),
            ] : null,
        ]);
    }
}
