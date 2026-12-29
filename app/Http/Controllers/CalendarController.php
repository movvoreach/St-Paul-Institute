<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AdminCoursePicker;
use App\Http\Requests\CalendarEventRequest;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Event;
use App\Models\Semester;
use App\Services\CalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CalendarController extends Controller
{
    use AdminCoursePicker;

    public function __construct(private readonly CalendarService $calendar) {}

    private function filters(Request $request): array
    {
        $type = $request->query('type');

        return array_filter([
            'academic_year_id' => $request->integer('academic_year_id') ?: null,
            'semester_id' => $request->integer('semester_id') ?: null,
            'type' => in_array($type, CalendarService::FILTER_TYPES, true) ? $type : null,
            'course_id' => $request->integer('course_id') ?: null,
        ]);
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Event::class);
        $user = $request->user();
        $filters = $this->filters($request);

        $years = AcademicYear::with('semesters')->orderByDesc('start_date')->get();
        $courses = $this->pickerCourses($request);
        $currentSemester = Semester::with('academicYear')->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->first();

        $upcoming = $this->calendar->upcoming($user, 45, 12);
        $stats = [
            'events' => $this->calendar->visibleEvents($user)->where('starts_at', '>=', now()->startOfMonth())->where('starts_at', '<=', now()->endOfMonth())->count(),
            'exams' => $this->calendar->visibleEvents($user)->where('event_type', 'exam')->where('starts_at', '>=', now())->count(),
            'holidays' => $this->calendar->visibleEvents($user)->where('event_type', 'holiday')->where('starts_at', '>=', now())->count(),
            'deadlines' => $upcoming->where('type', 'deadline')->count(),
        ];

        return view('calendar.index', [
            'filters' => $filters,
            'years' => $years,
            'courses' => $courses,
            'courseId' => $filters['course_id'] ?? null,
            'upcoming' => $upcoming,
            'stats' => $stats,
            'currentSemester' => $currentSemester,
            'canManage' => $user->can('create', Event::class),
            'types' => Event::TYPES + Event::DERIVED_TYPES,
        ]);
    }

    /** JSON feed for FullCalendar (?start=&end= are sent by the calendar). */
    public function feed(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Event::class);
        $from = $request->filled('start') ? Carbon::parse($request->query('start')) : now()->startOfMonth();
        $to = $request->filled('end') ? Carbon::parse($request->query('end')) : now()->endOfMonth();
        if ($from->diffInDays($to) > 400) {
            $to = $from->copy()->addDays(400);
        }

        $items = $this->calendar->items($request->user(), $from, $to, $this->filters($request));

        return response()->json($items->map(fn ($i) => [
            'id' => $i['id'],
            'title' => $i['title'],
            'start' => $i['start'],
            'end' => $i['end'],
            'allDay' => $i['all_day'],
            'color' => $i['color'],
            'display' => $i['type'] === 'term' ? 'background' : 'auto',
            'extendedProps' => $i,
        ])->values());
    }

    public function show(Event $event): View
    {
        Gate::authorize('view', $event);
        $event->load(['course', 'semester.academicYear', 'academicYear', 'creator']);

        return view('calendar.show', ['event' => $event, 'info' => $event->typeInfo()]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Event::class);
        $event = new Event([
            'event_type' => in_array($request->query('type'), array_keys(Event::TYPES), true) ? $request->query('type') : 'event',
            'audience' => 'all',
            'all_day' => true,
            'starts_at' => $request->filled('date') ? Carbon::parse($request->query('date')) : today(),
        ]);

        return view('calendar.form', $this->formData($request, $event));
    }

    public function store(CalendarEventRequest $request): RedirectResponse
    {
        $event = Event::create($request->eventData() + ['event_code' => Event::nextCode(), 'created_by' => $request->user()->id]);
        AuditLog::record('calendar.event_created', $event, 'Created calendar item "'.$event->title.'"', null, $event->only(['event_type', 'audience', 'starts_at', 'ends_at', 'course_id']));

        return redirect()->route('calendar.index', ['date' => $event->starts_at->toDateString()])
            ->with('success', __('បានបន្ថែម "').$event->title.__('" ទៅប្រតិទិន។'));
    }

    public function edit(Request $request, Event $event): View
    {
        Gate::authorize('update', $event);

        return view('calendar.form', $this->formData($request, $event));
    }

    public function update(CalendarEventRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);
        $old = $event->only(['title', 'event_type', 'audience', 'starts_at', 'ends_at', 'course_id']);
        $event->update($request->eventData());
        AuditLog::record('calendar.event_updated', $event, 'Updated calendar item "'.$event->title.'"', $old, $event->only(array_keys($old)));

        return redirect()->route('calendar.events.show', $event)->with('success', __('បានកែប្រែព្រឹត្តិការណ៍ដោយជោគជ័យ។'));
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);
        if ($event->rsvps()->exists() || $event->media()->exists()) {
            return back()->withErrors(['event' => __('ព្រឹត្តិការណ៍នេះមានអ្នកចុះឈ្មោះ ឬរូបភាព — មិនអាចលុបបានទេ។ សូមកែកាលបរិច្ឆេទ ឬចំណងជើងជំនួសវិញ។')]);
        }
        AuditLog::record('calendar.event_deleted', $event, 'Deleted calendar item "'.$event->title.'"', $event->only(['title', 'event_type', 'starts_at', 'ends_at']));
        $event->delete();

        return redirect()->route('calendar.index')->with('success', __('បានលុបព្រឹត្តិការណ៍។'));
    }

    private function formData(Request $request, Event $event): array
    {
        return [
            'event' => $event,
            'years' => AcademicYear::with('semesters')->orderByDesc('start_date')->get(),
            'courses' => Course::notArchived()->orderBy('course_code')->get(['course_id', 'course_code', 'course_name']),
            'types' => Event::TYPES,
            'audiences' => Event::AUDIENCES,
        ];
    }
}
