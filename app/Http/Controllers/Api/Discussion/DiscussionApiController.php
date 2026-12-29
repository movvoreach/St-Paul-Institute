<?php

namespace App\Http\Controllers\Api\Discussion;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportDiscussionRequest;
use App\Http\Requests\StoreDiscussionCommentRequest;
use App\Http\Requests\StoreDiscussionPostRequest;
use App\Http\Requests\UpdateDiscussionPostRequest;
use App\Http\Resources\DiscussionPresenter;
use App\Models\Course;
use App\Models\DiscussionComment;
use App\Models\DiscussionPost;
use App\Services\DiscussionAccessService;
use App\Services\DiscussionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Course discussion forum for the student website and mobile app. */
class DiscussionApiController extends Controller
{
    public function __construct(
        private readonly DiscussionAccessService $access,
        private readonly DiscussionService $forum,
    ) {}

    /** Courses whose forum the user can open (and post in). */
    public function courses(Request $request): JsonResponse
    {
        $user = $request->user();
        Gate::authorize('viewAny', DiscussionPost::class);
        $ids = $this->access->readableCourseIds($user);

        $courses = Course::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('course_id', $ids))
            ->orderBy('course_code')->get(['course_id', 'course_code', 'course_name', 'archived_at']);

        return response()->json(['data' => $courses->map(fn (Course $c) => [
            'id' => $c->course_id,
            'code' => $c->course_code,
            'name' => $c->course_name,
            'can_post' => Gate::forUser($user)->allows('create', [DiscussionPost::class, $c]),
        ])]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        Gate::authorize('viewAny', DiscussionPost::class);
        $filters = $request->validate([
            'course_id' => ['nullable', 'integer'],
            'content_lesson_id' => ['nullable','integer','min:1'],
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(DiscussionPost::TYPES)],
            'state' => ['nullable', Rule::in(['all', 'unanswered', 'solved', 'open', 'mine'])],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $ids = $this->access->readableCourseIds($user);
        $courseId = $filters['course_id'] ?? null;
        abort_if($courseId && $ids !== null && ! $ids->contains($courseId), 403, 'You are not enrolled in this course.');

        $moderated = $this->access->moderatedCourseIds($user);
        $posts = DiscussionPost::query()
            ->with(['course:course_id,course_code,course_name', 'lesson:content_lesson_id,title', 'author.roles'])
            ->withCount(['comments as replies_count' => fn ($q) => $q->where('status', 'published')])
            ->when($filters['content_lesson_id'] ?? null, fn ($q, $id) => $q->where('content_lesson_id', $id))
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->when(! $courseId && $ids !== null, fn ($q) => $q->whereIn('course_id', $ids))
            // Hidden threads: only their author and moderators.
            ->where(fn ($q) => $q->where('status', 'published')->orWhere('user_id', $user->id)
                ->when($moderated === null, fn ($w) => $w->orWhereRaw('1 = 1'))
                ->when($moderated !== null && $moderated->isNotEmpty(), fn ($w) => $w->orWhereIn('course_id', $moderated)))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->filterState($filters['state'] ?? null, $user)
            ->search($filters['q'] ?? null)
            ->orderByDesc('is_pinned')->orderByDesc('last_activity_at')->orderByDesc('discussion_post_id')
            ->paginate($filters['per_page'] ?? 10)->withQueryString();

        return response()->json([
            'data' => $posts->getCollection()->map(fn ($p) => DiscussionPresenter::summary($p, $user))->values(),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    public function store(StoreDiscussionPostRequest $request): JsonResponse
    {
        $course = Course::findOrFail($request->integer('course_id'));
        Gate::authorize('create', [DiscussionPost::class, $course]);
        if ($request->filled('content_lesson_id')) {
            $lesson = $course->lessons()->findOrFail($request->integer('content_lesson_id'));
            abort_unless($request->user()->isStaff() || ($lesson->visibility === 'visible' && !$lesson->locked()), 403);
        }
        $post = $this->forum->createPost($request->user(), $course, $request->validated());

        return response()->json(['message' => 'Posted.', 'data' => $this->detail($post, $request)], 201);
    }

    public function show(Request $request, DiscussionPost $discussion): JsonResponse
    {
        Gate::authorize('view', $discussion);

        return response()->json(['data' => $this->detail($discussion, $request)]);
    }

    public function update(UpdateDiscussionPostRequest $request, DiscussionPost $discussion): JsonResponse
    {
        Gate::authorize('update', $discussion);
        $discussion->update($request->validated());

        return response()->json(['message' => 'Updated.', 'data' => $this->detail($discussion, $request)]);
    }

    public function destroy(Request $request, DiscussionPost $discussion): JsonResponse
    {
        Gate::authorize('delete', $discussion);
        $this->forum->deletePost($request->user(), $discussion);

        return response()->json(['message' => 'Deleted.']);
    }

    public function reply(StoreDiscussionCommentRequest $request, DiscussionPost $discussion): JsonResponse
    {
        Gate::authorize('reply', $discussion);
        $comment = $this->forum->reply($request->user(), $discussion, $request->input('body'), $request->integer('parent_comment_id') ?: null);

        return response()->json(['message' => 'Replied.', 'comment_id' => $comment->discussion_comment_id, 'data' => $this->detail($discussion, $request)], 201);
    }

    public function updateComment(Request $request, DiscussionComment $comment): JsonResponse
    {
        Gate::authorize('update', $comment);
        $comment->update($request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']]));

        return response()->json(['message' => 'Updated.', 'data' => $this->detail($comment->post, $request)]);
    }

    public function destroyComment(Request $request, DiscussionComment $comment): JsonResponse
    {
        Gate::authorize('delete', $comment);
        $post = $comment->post;
        $this->forum->deleteComment($request->user(), $comment);

        return response()->json(['message' => 'Deleted.', 'data' => $this->detail($post, $request)]);
    }

    /** Body: {accepted_comment_id?: int|null, solved?: bool} */
    public function resolve(Request $request, DiscussionPost $discussion): JsonResponse
    {
        Gate::authorize('resolve', $discussion);
        $data = $request->validate([
            'accepted_comment_id' => ['nullable', 'integer', Rule::exists('discussion_comments', 'discussion_comment_id')
                ->where('discussion_post_id', $discussion->discussion_post_id)->where('status', 'published')->whereNull('deleted_at')],
            'solved' => ['nullable', 'boolean'],
        ]);
        $answer = isset($data['accepted_comment_id']) ? DiscussionComment::find($data['accepted_comment_id']) : null;
        $this->forum->resolve($request->user(), $discussion, $answer, $data['solved'] ?? true);

        return response()->json(['message' => 'Saved.', 'data' => $this->detail($discussion, $request)]);
    }

    public function like(Request $request, DiscussionPost $discussion, ?DiscussionComment $comment = null): JsonResponse
    {
        Gate::authorize('reply', $discussion);
        abort_if($discussion->status !== 'published', 403);
        if ($comment) {
            abort_unless($comment->discussion_post_id === $discussion->getKey() && $comment->status === 'published', 404);
        }
        $key = ['user_id' => $request->user()->id,
            ($comment ? 'discussion_comment_id' : 'discussion_post_id') => ($comment ?? $discussion)->getKey()];
        $table = \Illuminate\Support\Facades\DB::table('discussion_reactions');
        if ($request->isMethod('put')) {
            $table->insertOrIgnore($key + ['type'=>'like', 'created_at'=>now(), 'updated_at'=>now()]);
        } else {
            $table->where($key)->where('type','like')->delete();
        }
        return response()->json(['data' => $this->detail($discussion, $request)]);
    }

    public function moderate(Request $request, DiscussionPost $discussion): JsonResponse
    {
        Gate::authorize('moderate', $discussion);
        $data = $request->validate(['action' => ['required', Rule::in(DiscussionService::MODERATION_ACTIONS)]]);
        $this->forum->moderate($request->user(), $discussion, $data['action']);

        return response()->json(['message' => 'Saved.', 'data' => $this->detail($discussion, $request)]);
    }

    public function report(ReportDiscussionRequest $request, DiscussionPost $discussion): JsonResponse
    {
        Gate::authorize('report', $discussion);

        return $this->reported($this->forum->report($request->user(), $discussion, null, $request->input('reason'), $request->input('details')));
    }

    public function reportComment(ReportDiscussionRequest $request, DiscussionComment $comment): JsonResponse
    {
        Gate::authorize('report', $comment);

        return $this->reported($this->forum->report($request->user(), $comment->post, $comment, $request->input('reason'), $request->input('details')));
    }

    private function reported($report): JsonResponse
    {
        return $report
            ? response()->json(['message' => __('សូមអរគុណ។ គ្រូ ឬអ្នកគ្រប់គ្រងនឹងពិនិត្យមើល។ (Thank you — a teacher or administrator will review it.)')], 201)
            : response()->json(['message' => __('អ្នកបានរាយការណ៍រួចហើយ។ (You already reported this.)')], 200);
    }

    private function detail(DiscussionPost $post, Request $request): array
    {
        $post->load(['course:course_id,course_code,course_name', 'lesson:content_lesson_id,title', 'author.roles', 'comments.author.roles'])
            ->loadCount(['comments as replies_count' => fn ($q) => $q->where('status', 'published')]);

        return DiscussionPresenter::detail($post, $request->user());
    }
}
