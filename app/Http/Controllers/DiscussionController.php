<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AdminCoursePicker;
use App\Http\Requests\ReportDiscussionRequest;
use App\Http\Requests\StoreDiscussionCommentRequest;
use App\Http\Requests\StoreDiscussionPostRequest;
use App\Models\Course;
use App\Models\DiscussionComment;
use App\Models\DiscussionPost;
use App\Models\DiscussionReport;
use App\Services\DiscussionAccessService;
use App\Services\DiscussionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Web admin forum: admins moderate every course, teachers their assigned courses,
 * support / reviewers read. Students take part through the student website.
 */
class DiscussionController extends Controller
{
    use AdminCoursePicker;

    public function __construct(
        private readonly DiscussionAccessService $access,
        private readonly DiscussionService $forum,
    ) {}

    private function forumCourses(Request $request)
    {
        $ids = $this->access->readableCourseIds($request->user());

        return Course::query()->when($ids !== null, fn ($q) => $q->whereIn('course_id', $ids))
            ->orderBy('course_code')->get(['course_id', 'course_code', 'course_name', 'archived_at']);
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', DiscussionPost::class);
        $filters = $request->validate([
            'course_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(DiscussionPost::TYPES)],
            'state' => ['nullable', Rule::in(['unanswered', 'open', 'solved', 'locked', 'hidden', 'mine'])],
        ]);
        $user = $request->user();
        $courses = $this->forumCourses($request);
        $courseId = $request->integer('course_id') ?: null;
        abort_if($courseId && ! $courses->contains('course_id', $courseId), 403, 'This is not one of your classes.');
        $scope = $courseId ? collect([$courseId]) : $courses->pluck('course_id');

        $posts = DiscussionPost::with(['course:course_id,course_code,course_name', 'lesson:content_lesson_id,title', 'author.roles', 'acceptedComment'])
            ->withCount(['comments as replies_count' => fn ($q) => $q->where('status', 'published')])
            ->withCount(['reports as open_reports_count' => fn ($q) => $q->where('status', 'open')])
            ->whereIn('course_id', $scope)
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->filterState($filters['state'] ?? null, $user)
            ->search($filters['q'] ?? null)
            ->orderByDesc('is_pinned')->orderByDesc('last_activity_at')->orderByDesc('discussion_post_id')
            ->paginate(15)->withQueryString();

        $base = DiscussionPost::whereIn('course_id', $courses->pluck('course_id'));
        $moderated = $this->access->moderatedCourseIds($user);

        return view('discussions.index', [
            'courses' => $courses,
            'courseId' => $courseId,
            'posts' => $posts,
            'filters' => $filters,
            'personName' => fn ($u) => $this->personName($u),
            'postableCourses' => $courses->filter(fn ($c) => Gate::allows('create', [DiscussionPost::class, $c]))->values(),
            'isModerator' => $this->access->isModerator($user),
            'stats' => [
                'posts' => (clone $base)->count(),
                'questions' => (clone $base)->where('type', 'question')->count(),
                'unanswered' => (clone $base)->whereDoesntHave('comments', fn ($c) => $c->where('status', 'published'))->count(),
                'solved' => (clone $base)->whereNotNull('resolved_at')->count(),
                'reports' => DiscussionReport::where('status', 'open')
                    ->when($moderated !== null, fn ($q) => $q->whereHas('post', fn ($p) => $p->whereIn('course_id', $moderated)))->count(),
            ],
        ]);
    }

    public function store(StoreDiscussionPostRequest $request)
    {
        $course = Course::findOrFail($request->integer('course_id'));
        Gate::authorize('create', [DiscussionPost::class, $course]);
        $post = $this->forum->createPost($request->user(), $course, $request->validated());

        return redirect()->route('discussions.show', $post)->with('success', __('បានបង្ហោះការពិភាក្សា ✓'));
    }

    public function show(Request $request, DiscussionPost $discussion)
    {
        Gate::authorize('view', $discussion);
        $discussion->load([
            'course', 'lesson', 'author.roles',
            'comments' => fn ($q) => $q->with(['author.roles', 'parent.author'])->withCount(['reports as open_reports_count' => fn ($r) => $r->where('status', 'open')])->oldest(),
        ])->loadCount(['reports as open_reports_count' => fn ($q) => $q->where('status', 'open')]);

        return view('discussions.show', [
            'post' => $discussion,
            'personName' => fn ($u) => $this->personName($u),
            'canModerate' => Gate::allows('moderate', $discussion),
            'canReply' => Gate::allows('reply', $discussion),
            'canResolve' => Gate::allows('resolve', $discussion),
            'reasons' => DiscussionReport::REASON_LABELS,
        ]);
    }

    public function reply(StoreDiscussionCommentRequest $request, DiscussionPost $discussion)
    {
        Gate::authorize('reply', $discussion);
        $comment = $this->forum->reply($request->user(), $discussion, $request->input('body'), $request->integer('parent_comment_id') ?: null);

        return redirect()->to(route('discussions.show', $discussion).'#comment-'.$comment->discussion_comment_id)->with('success', __('បានឆ្លើយតប ✓'));
    }

    public function update(Request $request, DiscussionPost $discussion)
    {
        Gate::authorize('moderate', $discussion);
        $data = $request->validate(['action' => ['required', Rule::in(DiscussionService::MODERATION_ACTIONS)]]);
        $this->forum->moderate($request->user(), $discussion, $data['action']);

        $msg = [
            'pin' => __('បានខ្ទាស់ប្រកាស 📌'), 'unpin' => __('បានដកការខ្ទាស់'), 'lock' => __('បានចាក់សោការពិភាក្សា — និស្សិតមិនអាចឆ្លើយបានទៀតទេ'),
            'unlock' => __('បានដោះសោការពិភាក្សា'), 'hide' => __('បានលាក់ប្រកាសពីនិស្សិត'), 'publish' => __('បានបង្ហាញប្រកាសវិញ'),
        ][$data['action']];

        return back()->with('success', $msg);
    }

    public function resolve(Request $request, DiscussionPost $discussion)
    {
        Gate::authorize('resolve', $discussion);
        $data = $request->validate([
            'accepted_comment_id' => ['nullable', 'integer', Rule::exists('discussion_comments', 'discussion_comment_id')
                ->where('discussion_post_id', $discussion->discussion_post_id)->where('status', 'published')->whereNull('deleted_at')],
            'solved' => ['required', 'boolean'],
        ]);
        $answer = ! empty($data['accepted_comment_id']) ? DiscussionComment::find($data['accepted_comment_id']) : null;
        $this->forum->resolve($request->user(), $discussion, $answer, (bool) $data['solved']);

        return back()->with('success', $data['solved'] ? __('បានសម្គាល់ថាបានដោះស្រាយ ✓') : __('បានបើកសំណួរម្តងទៀត'));
    }

    public function destroy(Request $request, DiscussionPost $discussion)
    {
        Gate::authorize('delete', $discussion);
        $this->forum->deletePost($request->user(), $discussion);

        return redirect()->route('discussions.index')->with('success', __('បានលុបប្រកាស។'));
    }

    public function updateComment(Request $request, DiscussionComment $comment)
    {
        Gate::authorize('moderate', $comment);
        $data = $request->validate(['status' => ['required', Rule::in(['published', 'hidden'])]]);
        $this->forum->setCommentStatus($request->user(), $comment, $data['status']);

        return back()->with('success', $data['status'] === 'hidden' ? __('បានលាក់មតិ') : __('បានបង្ហាញមតិវិញ'));
    }

    public function destroyComment(Request $request, DiscussionComment $comment)
    {
        Gate::authorize('delete', $comment);
        $this->forum->deleteComment($request->user(), $comment);

        return back()->with('success', __('បានលុបមតិ។'));
    }

    public function report(ReportDiscussionRequest $request, DiscussionPost $discussion)
    {
        $comment = $request->filled('comment_id')
            ? DiscussionComment::where('discussion_post_id', $discussion->discussion_post_id)->findOrFail($request->integer('comment_id'))
            : null;
        Gate::authorize('report', $comment ?? $discussion);
        $report = $this->forum->report($request->user(), $discussion, $comment, $request->input('reason'), $request->input('details'));

        return back()->with('success', $report ? __('បានរាយការណ៍ ✓') : __('អ្នកបានរាយការណ៍រួចហើយ។'));
    }

    /** Reports queue: open reports in the courses this person moderates. */
    public function reports(Request $request)
    {
        $user = $request->user();
        abort_unless($this->access->isModerator($user), 403);
        $filters = $request->validate(['status' => ['nullable', Rule::in(DiscussionReport::STATUSES)], 'course_id' => ['nullable', 'integer']]);
        $status = $filters['status'] ?? 'open';
        $moderated = $this->access->moderatedCourseIds($user);
        $courses = Course::query()->when($moderated !== null, fn ($q) => $q->whereIn('course_id', $moderated))->orderBy('course_code')->get(['course_id', 'course_code', 'course_name']);
        $courseId = $request->integer('course_id') ?: null;
        abort_if($courseId && ! $courses->contains('course_id', $courseId), 403);

        $scope = fn ($q) => $q->whereHas('post', fn ($p) => $p->withTrashed()->whereIn('course_id', $courseId ? [$courseId] : $courses->pluck('course_id')));

        $reports = DiscussionReport::with(['reporter', 'handler', 'post.course', 'post.author', 'comment.author'])
            ->where($scope)->where('status', $status)
            ->latest()->paginate(15)->withQueryString();

        return view('discussions.reports', [
            'reports' => $reports,
            'status' => $status,
            'courses' => $courses,
            'courseId' => $courseId,
            'counts' => DiscussionReport::where($scope)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'personName' => fn ($u) => $this->personName($u),
        ]);
    }

    public function handleReport(Request $request, DiscussionReport $report)
    {
        $post = $report->post;
        abort_unless($post && $this->access->canModerate($request->user(), (int) $post->course_id), 403);
        $data = $request->validate(['action' => ['required', Rule::in(['hide', 'delete', 'dismiss'])]]);
        abort_if($report->status !== 'open', 422, 'This report was already handled.');
        $this->forum->handleReport($request->user(), $report, $data['action']);

        return back()->with('success', ['hide' => __('បានលាក់ខ្លឹមសារ និងបិទការរាយការណ៍'), 'delete' => __('បានលុបខ្លឹមសារ និងបិទការរាយការណ៍'), 'dismiss' => __('បានច្រានចោលការរាយការណ៍')][$data['action']]);
    }
}
