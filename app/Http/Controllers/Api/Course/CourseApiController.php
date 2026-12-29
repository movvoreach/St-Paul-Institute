<?php

namespace App\Http\Controllers\Api\Course;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Services\CourseService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseApiController extends Controller
{
    use ScopesCourseAccess;

    public function __construct(private readonly CourseService $courseService)
    {
    }

    /** Public catalogue: guests see public courses, students also see university-only
     *  courses and private ones they are enrolled in, staff see everything. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate([
            'q' => 'nullable|string|max:120', 'category' => 'nullable|integer',
            'level' => 'nullable|in:beginner,intermediate,advanced',
            'status' => 'nullable|in:approved,draft,pending,rejected,archived',
            'page' => 'nullable|integer|min:1', 'per_page' => 'nullable|integer|min:1|max:60',
            'manage' => 'sometimes|boolean',
        ]);
        $query = Course::with(['category', 'teachers'])->latest('course_id');
        if ($request->boolean('manage')) {
            abort_unless($this->isStaff($request->user()), 403);
            $this->scopeCourses($query, $request->user());
        }
        if ($q = $v['q'] ?? null) {
            $query->where(fn ($b) => $b->whereLike('course_name', "%$q%")->orWhereLike('course_code', "%$q%"));
        }
        if ($level = $v['level'] ?? null) $query->where('level', $level);
        if ($category = $v['category'] ?? null) $query->where('course_category_id', $category);
        if ($status = $v['status'] ?? null) {
            $status === 'archived' ? $query->whereNotNull('archived_at') : $query->whereNull('archived_at')->where('approval_status', $status);
        }
        $rows = $query->get()->filter(fn (Course $c) => $this->canSee($request, $c))->values();
        if (!isset($v['per_page'])) return CourseResource::collection($rows);
        $page = $v['page'] ?? 1;
        return CourseResource::collection(new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, $v['per_page'])->values(), $rows->count(), $v['per_page'], $page,
            ['path' => $request->url(), 'query' => $request->query()]
        ));
    }

    public function workflow(Request $request, Course $course): CourseResource
    {
        $v = $request->validate([
            'action' => 'required|in:submit,approve,reject,archive,restore',
            'note' => 'nullable|required_if:action,reject|string|max:1000',
            'visibility' => 'nullable|in:public,private,university_students',
        ]);
        $user = $request->user();
        DB::transaction(function () use ($course, $user, $v) {
            $item = Course::lockForUpdate()->findOrFail($course->getKey());
            $action = $v['action'];
            if ($action === 'submit') {
                Gate::authorize('update', $item);
                abort_unless($item->canBeSubmitted() && !$item->isArchived(), 409);
                $this->courseService->submitForReview($item, $user);
                return;
            }
            abort_unless($this->isAdmin($user), 403);
            Gate::authorize(in_array($action, ['archive', 'restore']) ? 'delete' : 'publish', $item);
            abort_if($item->isArchived() !== ($action === 'restore'), 409);
            if (in_array($action, ['approve', 'reject'])) abort_unless($item->approval_status === 'pending', 409);
            match ($action) {
                'approve' => $this->courseService->approve($item, $user, $v['visibility'] ?? 'public', $v['note'] ?? null),
                'reject' => $this->courseService->reject($item, $user, $v['note']),
                'archive' => $this->courseService->archive($item, $user),
                'restore' => $this->courseService->restore($item, $user),
            };
        });
        return new CourseResource($course->fresh());
    }

    public function store(StoreCourseRequest $request): JsonResponse
    {
        $data = $this->restrictCourseInput($request->user(), $request->validated(), true);
        $course = $this->courseService->create($data, $request->user()?->id);

        return (new CourseResource($course->load('category')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Course $course): CourseResource
    {
        abort_unless($this->canSee($request, $course), 404);

        return new CourseResource($course->load('category'));
    }

    public function update(UpdateCourseRequest $request, Course $course): CourseResource
    {
        $this->courseService->update($course, $this->restrictCourseInput($request->user(), $request->validated(), false));

        return new CourseResource($course->fresh()->load('category'));
    }

    public function destroy(Request $request, Course $course): JsonResponse
    {
        abort_unless($this->canOpenCourse($request->user(), $course->course_id), 403, 'This is not one of your courses.');

        if ($history = $this->courseService->historyCounts($course)) {
            return response()->json([
                'message' => 'This course has academic history and cannot be deleted. Archive it instead.',
                'history' => $history,
            ], 409);
        }

        $this->courseService->delete($course);

        return response()->json([
            'message' => 'Course deleted successfully.',
        ]);
    }

    private function canSee(Request $request, Course $course): bool
    {
        return $this->canSeeCourse($request->user('sanctum'), $course);
    }
}
