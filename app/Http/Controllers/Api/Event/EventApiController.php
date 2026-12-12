<?php

namespace App\Http\Controllers\Api\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Academic events, workshops, exams and deadlines — stored in the database,
 * with RSVPs and a per-event photo/video gallery (media_assets.event_id).
 */
class EventApiController extends Controller
{
    private const CATEGORIES = ['Workshop', 'Exam', 'Deadline', 'Campus', 'Sports', 'Culture'];

    /** The bearer token is optional on public routes: resolve the user if one was sent. */
    private function viewer(Request $request): ?User
    {
        return $request->user('sanctum');
    }

    private function row(Event $e, ?User $viewer, bool $detail = false): array
    {
        $now = now();
        $end = $e->ends_at ?? $e->starts_at->copy()->addHours(2);
        $status = $end->lt($now) ? 'past'
            : ($e->starts_at->lte($now) ? 'ongoing'
            : ($e->starts_at->diffInHours($now, true) <= 72 ? 'urgent' : 'upcoming'));

        $rsvpCount = $e->rsvps_count ?? $e->rsvps()->count();
        $row = [
            'id' => $e->id,
            'event_code' => $e->event_code,
            'title' => $e->title,
            'title_kh' => $e->title_kh,
            'category' => $e->category,
            // Legacy display fields kept for older screens
            'date' => $e->starts_at->toDateString(),
            'time' => $e->starts_at->format('h:i A').($e->ends_at ? ' - '.$e->ends_at->format('h:i A') : ''),
            'starts_at' => $e->starts_at->toIso8601String(),
            'ends_at' => optional($e->ends_at)->toIso8601String(),
            'location' => $e->location,
            'speaker' => $e->speaker,
            'description' => $e->description,
            'is_featured' => $e->is_featured,
            'status' => $status,
            'capacity' => $e->capacity,
            'attendees_count' => $e->base_attendees + $rsvpCount,
            'image_url' => $e->coverImageUrl(),
            'photos_count' => $e->media_count ?? $e->media()->count(),
            'is_going' => $viewer ? $e->rsvps()->where('user_id', $viewer->id)->exists() : false,
            'event_type' => $e->event_type ?: 'event',
            'type_label' => $e->typeInfo()['label'],
            'color' => $e->typeInfo()['color'],
            'all_day' => (bool) $e->all_day,
            'audience' => $e->audience ?? 'all',
            'course_id' => $e->course_id,
            'semester_id' => $e->semester_id,
        ];

        if ($detail) {
            $row['agenda'] = $e->agenda ?? [];
            $row['attendees'] = $e->attendees()->latest('event_rsvps.created_at')->limit(8)->get()
                ->map(function (User $u) {
                    $latin = trim(($u->first_name_latin ?? '').' '.($u->last_name_latin ?? ''));

                    return ['id' => $u->id, 'name' => $latin ?: $u->name];
                });
            $row['photos'] = $e->media()->get();
        }

        return $row;
    }

    public function index(Request $request): JsonResponse
    {
        $viewer = $this->viewer($request);
        // Course-only and staff/student-only items follow the same rules as the calendar.
        $query = app(\App\Services\CalendarService::class)->visibleEvents($viewer)->withCount(['rsvps', 'media']);
        if ($request->filled('type') && isset(Event::TYPES[$request->type])) {
            $query->where('event_type', $request->type);
        }

        if ($request->filled('category') && strtolower($request->category) !== 'all') {
            $query->where('category', $request->category);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")
                ->orWhere('title_kh', 'like', "%{$s}%")
                ->orWhere('description', 'like', "%{$s}%")
                ->orWhere('location', 'like', "%{$s}%"));
        }
        if ($request->query('when') === 'past') {
            $query->where('starts_at', '<', now())->orderByDesc('starts_at');
        } elseif ($request->query('when') === 'upcoming') {
            $query->where(fn ($q) => $q->where('ends_at', '>=', now())->orWhere('starts_at', '>=', now()))->orderBy('starts_at');
        } else {
            $query->orderBy('starts_at');
        }

        $events = $query->get()->map(fn (Event $e) => $this->row($e, $viewer))->values();

        return response()->json(['status' => 'success', 'count' => $events->count(), 'data' => $events]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $viewer = $this->viewer($request);
        $event = app(\App\Services\CalendarService::class)->visibleEvents($viewer)->withCount(['rsvps', 'media'])->findOrFail($id);

        return response()->json(['status' => 'success', 'data' => $this->row($event, $viewer, true)]);
    }

    public function cover(int $id): BinaryFileResponse|RedirectResponse
    {
        $event = Event::findOrFail($id);
        $disk = Storage::disk('public');
        abort_unless($event->cover_path && $disk->exists($event->cover_path), 404);

        if (config('filesystems.disks.public.driver') === 's3') {
            return redirect()->away($disk->temporaryUrl($event->cover_path, now()->addMinutes(10)));
        }

        return response()->file($disk->path($event->cover_path), ['Cache-Control' => 'public, max-age=86400']);
    }

    /** Toggle the current user's RSVP. */
    public function rsvp(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $event = app(\App\Services\CalendarService::class)->visibleEvents($user)->findOrFail($id);
        $end = $event->ends_at ?? $event->starts_at->copy()->addHours(2);
        abort_if($end->lt(now()), 422, 'This event has already finished.');

        $existing = EventRsvp::where('event_id', $id)->where('user_id', $user->id)->first();
        if ($existing) {
            $existing->delete();
            $going = false;
        } else {
            $taken = $event->base_attendees + $event->rsvps()->count();
            abort_if($event->capacity && $taken >= $event->capacity, 422, 'Sorry, this event is full.');
            EventRsvp::create(['event_id' => $id, 'user_id' => $user->id]);
            $going = true;
        }

        $event->loadCount(['rsvps', 'media']);

        return response()->json([
            'message' => $going ? 'You are going!' : 'RSVP cancelled.',
            'data' => $this->row($event, $user),
        ]);
    }

    /** Teachers/admins create events, optionally with a cover photo upload. */
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'title' => 'required|string|max:255',
            'title_kh' => 'nullable|string|max:255',
            'category' => 'required|in:'.implode(',', self::CATEGORIES),
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'location' => 'nullable|string|max:255',
            'speaker' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'capacity' => 'nullable|integer|min:1',
            'is_featured' => 'nullable|boolean',
            'agenda' => 'nullable|string', // JSON string from multipart form: [{"time":"08:30","title":"..."}]
            'cover' => 'nullable|image|max:10240',
            'cover_url' => 'nullable|url',
        ]);

        $data = collect($v)->except(['cover', 'agenda'])->all();
        $data['agenda'] = isset($v['agenda']) ? (json_decode($v['agenda'], true) ?: null) : null;
        $data['created_by'] = $request->user()->id;
        $data['event_type'] = ['Exam' => 'exam', 'Deadline' => 'academic'][$v['category']] ?? 'event';
        $data['event_code'] = 'EVT-'.strtoupper(Str::random(6));
        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('events/covers', 'public');
        }

        $event = Event::create($data);
        $event->loadCount(['rsvps', 'media']);

        return response()->json(['message' => 'Event created.', 'data' => $this->row($event, $request->user(), true)], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $event = Event::findOrFail($id);
        abort_unless($user->hasRole(['super-admin', 'admin']) || $event->created_by === $user->id, 403,
            'Only the organiser or an admin can delete this event.');
        $cover = $event->cover_path;
        $event->delete();
        if ($cover) {
            Storage::disk('public')->delete($cover);
        }

        return response()->json(['message' => 'Event deleted.']);
    }
}
