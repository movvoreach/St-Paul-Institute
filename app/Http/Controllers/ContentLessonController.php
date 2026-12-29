<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Requests\StoreContentLessonRequest;
use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\CourseModule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContentLessonController extends Controller
{
    use ScopesCourseAccess;

    public function create(Request $request)
    {
        // Teachers pick only from their own courses.
        $scope = $this->scopedCourseIds($request->user());
        $courses = Course::with('courseModules')
            ->when($scope !== null, fn ($q) => $q->whereIn('course_id', $scope))
            ->orderBy('course_name')->get();
        $modules = CourseModule::with('course')
            ->whereIn('course_id', $courses->pluck('course_id'))
            ->orderBy('course_id')->orderBy('module_number')->get();
        $existingSlugs = ContentLesson::pluck('slug')->values();

        $selectedCourse = $courses->firstWhere('course_id', (int) $request->query('course_id'));
        $selectedModule = $modules->firstWhere('course_module_id', (int) $request->query('course_module_id'));

        return view('content_lessons.create', compact('courses', 'modules', 'existingSlugs', 'selectedCourse', 'selectedModule'));
    }

    public function storeContent(StoreContentLessonRequest $request)
    {
        $validated = $request->validated();
        $module = CourseModule::findOrFail($validated['course_module_id']);
        abort_unless($this->canOpenCourse($request->user(), $module->course_id), 403);

        $thumbnailPath = $request->file('thumbnail')?->store('content/thumbnails', 'public');
        $videoUploadPath = $request->file('video_upload')?->store('content/videos', 'local');
        $videoThumbnailPath = $request->file('video_thumbnail')?->store('content/video-thumbnails', 'public');
        $documentPath = $request->file('document.document_file')?->store('content/documents', 'local');

        $attachmentFiles = [];
        foreach ($request->file('attachments', []) as $file) {
            if (! $file) {
                continue;
            }

            $attachmentFiles[] = [
                'name' => $file->getClientOriginalName(),
                'type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'path' => $file->store('content/attachments', 'local'),
                'downloadable' => true,
            ];
        }

        $status = $validated['status'] ?? 'draft';
        $publishedAt = null;
        if ($status === 'published' && ! empty($validated['publish_date'])) {
            $publishedAt = trim($validated['publish_date'] . ' ' . ($validated['publish_time'] ?? '00:00'));
        }

        ContentLesson::create([
            'course_id' => $module->course_id,
            'course_module_id' => $module->course_module_id,
            'module_number' => $module->module_number,
            'module_title' => $module->title,
            'title' => $validated['title'],
            'slug' => ($validated['slug'] ?? null) ?: $this->uniqueSlug($validated['title']),
            'content_type' => $validated['content_type'],
            'summary' => $validated['summary'] ?? null,
            'body' => $validated['body'],
            'video_url' => $validated['video_url'] ?? null,
            'external_url' => $validated['content_type'] === 'url' ? $validated['external_url'] : null,
            'file_path' => $documentPath,
            'duration_minutes' => $validated['video_duration'] ?? null,
            'position' => $validated['position'],
            'completion_required' => $request->boolean('is_required'),
            'visibility' => $status === 'draft' ? 'hidden' : 'visible',
            'max_score' => $request->input('assignment.maximum_score'),
            'passing_score' => $request->input('quiz.passing_score'),
            'metadata' => $this->metadata($request, $validated, $thumbnailPath, $videoUploadPath, $videoThumbnailPath, $documentPath, $attachmentFiles),
            'available_from' => $publishedAt,
            'is_published' => $status === 'published',
        ]);

        $message = __('បានរក្សាទុក «') . $validated['title'] . __('» ដោយជោគជ័យ។');

        // Moodle-style buttons: "Save and add another" stays in the same module,
        // "Save and return to course" goes back to the course page.
        if ($request->input('return_to') === 'another') {
            return redirect()
                ->route('lessons.create', [
                    'course_id' => $module->course_id,
                    'course_module_id' => $module->course_module_id,
                    'type' => $validated['content_type'],
                ])
                ->with('success', $message);
        }

        return redirect()
            ->route('courses.modules.index', $module->course_id)
            ->with('success', $message);
    }

    public function store(Request $request, CourseModule $module)
    {
        abort_unless($this->canOpenCourse($request->user(), $module->course_id), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content_type' => 'required|in:lesson,page,video,file,url,assignment,quiz,forum',
            'summary' => 'nullable|string',
            'body' => 'nullable|string',
        ]);

        $validated['course_id'] = $module->course_id;
        $validated['course_module_id'] = $module->course_module_id;
        $validated['module_number'] = $module->module_number;
        $validated['module_title'] = $module->title;
        $validated['slug'] = $this->uniqueSlug($validated['title']);
        $validated['position'] = (ContentLesson::where('course_module_id', $module->course_module_id)->max('position') ?? 0) + 1;

        $module->lessons()->create($validated);

        return redirect()->back()->with('success', 'Content has been created successfully.');
    }

    /** Add, change or reorder the videos of an existing lesson. */
    public function videos(Request $request, ContentLesson $lesson)
    {
        $this->authorizeVideos($request, $lesson);

        return view('content_lessons.videos', [
            'lesson' => $lesson,
            'rows' => $lesson->linkedVideos(),
            'hasUpload' => $lesson->hasUploadedVideo(),
        ]);
    }

    public function updateVideos(Request $request, ContentLesson $lesson)
    {
        $this->authorizeVideos($request, $lesson);
        $request->merge(['videos' => ContentLesson::filledVideoRows($request->input('videos', []))]);
        $rows = ContentLesson::cleanVideos($request->validate(ContentLesson::VIDEO_RULES)['videos'] ?? []);

        $metadata = $lesson->metadata ?? [];
        $changes = [];
        if (! $lesson->hasUploadedVideo()) {
            if (! $rows && $lesson->content_type === 'video') {
                throw ValidationException::withMessages(['videos' => __('មេរៀនវីដេអូត្រូវមានវីដេអូយ៉ាងតិចមួយ។')]);
            }
            $main = array_shift($rows);
            $changes = ['video_url' => $main['url'] ?? null, 'duration_minutes' => $main ? $main['minutes'] : $lesson->duration_minutes];
            data_set($metadata, 'video.title', $main['title'] ?? null);
            data_set($metadata, 'video.url', $main['url'] ?? null);
        }
        $metadata['videos'] = $rows;
        $lesson->update($changes + ['metadata' => $metadata]);

        return redirect()->route('courses.modules.index', $lesson->course_id)->with('success', __('បានរក្សាទុកវីដេអូដោយជោគជ័យ។'));
    }

    private function authorizeVideos(Request $request, ContentLesson $lesson): void
    {
        Gate::authorize('update', $lesson);
        abort_unless($this->canOpenCourse($request->user(), (int) $lesson->course_id), 403);
        // Link and file lessons use video_url for their resource, not for a video.
        abort_if(in_array($lesson->content_type, ['file', 'url'], true), 404);
    }

    private function metadata(Request $request, array $validated, ?string $thumbnailPath, ?string $videoUploadPath, ?string $videoThumbnailPath, ?string $documentPath, array $attachmentFiles): array
    {
        return [
            'private_files' => true,
            'thumbnail' => $thumbnailPath,
            'learning' => [
                'is_required' => $request->boolean('is_required'),
                'track_progress' => $request->boolean('track_progress'),
                'auto_complete' => $request->boolean('auto_complete'),
                'unlock_next' => $request->boolean('unlock_next'),
                'completion_type' => $validated['completion_type'],
                'minimum_watch_percentage' => $validated['minimum_watch_percentage'] ?? null,
                'require_watch_before_completion' => $request->boolean('require_watch_before_completion'),
                'prevent_skipping' => $request->boolean('prevent_skipping'),
                'auto_mark_completed' => $request->boolean('auto_mark_completed'),
            ],
            'video' => [
                'source' => $validated['video_source'] ?? null,
                'url' => $validated['video_url'] ?? null,
                'upload_path' => $videoUploadPath,
                'thumbnail_path' => $videoThumbnailPath,
                'transcript' => $request->input('video_transcript'),
            ],
            'videos' => ContentLesson::cleanVideos($validated['videos'] ?? []),
            'quiz' => $request->input('quiz', []),
            'assignment' => $request->input('assignment', []),
            'document' => array_merge($request->input('document', []), ['path' => $documentPath]),
            'attachments' => $attachmentFiles,
            'access' => $request->input('access', []),
            'publishing' => [
                'status' => $validated['status'],
                'publish_date' => $validated['publish_date'] ?? null,
                'publish_time' => $validated['publish_time'] ?? null,
                'published_by' => $request->input('published_by'),
            ],
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $baseSlug = Str::slug($title) ?: 'content';
        $slug = $baseSlug;
        $count = 1;

        while (ContentLesson::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $count++;
        }

        return $slug;
    }
}
