<?php

namespace App\Http\Controllers\Api\Course;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Controllers\Controller;
use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\CourseModule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Simple curriculum editing for the mobile app: modules ("chapters") and their
 * lessons. Only staff who manage the course may change it.
 */
class CurriculumApiController extends Controller
{
    use ScopesCourseAccess;

    /** Modules with all their lessons (including hidden drafts, which staff can see). */
    public function index(Request $request, Course $course): JsonResponse
    {
        $this->authorizeCourse($request, $course);

        $lessons = ContentLesson::where('course_id', $course->course_id)
            ->orderBy('module_number')->orderBy('position')->get()
            ->groupBy('module_number');

        $modules = CourseModule::where('course_id', $course->course_id)->orderBy('module_number')->get();

        // Lessons whose module number has no course_modules row still get a chapter.
        $numbers = $modules->pluck('module_number')->merge($lessons->keys())->map(fn ($n) => (int) $n)->unique()->sort()->values();

        $data = $numbers->map(function (int $n) use ($modules, $lessons) {
            $module = $modules->firstWhere('module_number', $n);
            $items = $lessons->get($n, collect());

            return [
                'id' => $module?->course_module_id,
                'module_number' => $n,
                'title' => $module?->title ?? ($items->first()?->module_title ?: "Module {$n}"),
                'lessons' => $items->map(fn (ContentLesson $l) => [
                    'id' => $l->content_lesson_id,
                    'title' => $l->title,
                    'content_type' => $l->content_type,
                    'duration_minutes' => $l->duration_minutes,
                    'visibility' => $l->visibility,
                    'video_url' => $l->video_url,
                    'summary' => $l->summary,
                ])->values(),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function storeModule(Request $request, Course $course): JsonResponse
    {
        $this->authorizeCourse($request, $course);
        $v = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $module = DB::transaction(function () use ($course, $v) {
            $next = max(
                (int) CourseModule::where('course_id', $course->course_id)->max('module_number'),
                (int) ContentLesson::where('course_id', $course->course_id)->max('module_number'),
            ) + 1;

            return CourseModule::create([
                'course_id' => $course->course_id,
                'module_number' => $next,
                'title' => $v['title'],
                'description' => $v['description'] ?? null,
            ]);
        });

        return response()->json(['message' => 'Chapter added.', 'data' => $module], 201);
    }

    public function storeLesson(Request $request, Course $course): JsonResponse
    {
        $this->authorizeCourse($request, $course);
        $v = $request->validate([
            'module_number' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'content_type' => ['nullable', Rule::in(['lesson', 'video', 'assignment', 'quiz'])],
            'summary' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:50000'],
            'video_url' => ['nullable', 'url', 'max:500', Rule::requiredIf(fn () => $request->input('content_type') === 'video')],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'publish' => ['nullable', 'boolean'],
        ]);

        $module = CourseModule::where('course_id', $course->course_id)->where('module_number', $v['module_number'])->first();
        $hasLessons = ContentLesson::where('course_id', $course->course_id)->where('module_number', $v['module_number'])->exists();
        if (! $module && ! $hasLessons) {
            return response()->json([
                'message' => 'That chapter does not exist in this course.',
                'errors' => ['module_number' => ['That chapter does not exist in this course.']],
            ], 422);
        }

        $publish = $v['publish'] ?? true;
        $lesson = ContentLesson::create([
            'course_id' => $course->course_id,
            'course_module_id' => $module?->course_module_id,
            'module_number' => $v['module_number'],
            'module_title' => $module?->title,
            'title' => $v['title'],
            'slug' => $this->uniqueSlug($v['title']),
            'content_type' => $v['content_type'] ?? 'lesson',
            'summary' => $v['summary'] ?? null,
            'body' => $v['body'] ?? null,
            'video_url' => $v['video_url'] ?? null,
            'duration_minutes' => $v['duration_minutes'] ?? null,
            'position' => (int) ContentLesson::where('course_id', $course->course_id)->where('module_number', $v['module_number'])->max('position') + 1,
            'visibility' => $publish ? 'visible' : 'hidden',
            'is_published' => $publish,
        ]);

        return response()->json(['message' => 'Lesson added.', 'data' => ['id' => $lesson->content_lesson_id]], 201);
    }

    public function destroyLesson(Request $request, ContentLesson $lesson): JsonResponse
    {
        abort_unless($this->canManageCourse($request->user(), (int) $lesson->course_id), 403, 'This is not one of your courses.');
        $lesson->delete();

        return response()->json(['message' => 'Lesson deleted.']);
    }

    private function authorizeCourse(Request $request, Course $course): void
    {
        abort_unless($this->canManageCourse($request->user(), $course->course_id), 403, 'This is not one of your courses.');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'lesson';
        $slug = $base;
        $i = 2;
        while (ContentLesson::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
