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
        return CourseResource::collection(
            $this->courseService->getAll()->filter(fn (Course $c) => $this->canSee($request, $c))->values()
        );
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

        try {
            $this->courseService->delete($course);
        } catch (QueryException) {
            return response()->json([
                'message' => 'Course cannot be deleted because it is used by other records.',
            ], 409);
        }

        return response()->json([
            'message' => 'Course deleted successfully.',
        ]);
    }

    private function canSee(Request $request, Course $course): bool
    {
        $visibility = $course->visibility ?? 'public';
        if ($visibility === 'public') {
            return true;
        }
        $user = $request->user('sanctum');
        if (! $user) {
            return false;
        }
        if ($this->isStaff($user)) {
            return true;
        }

        return $visibility === 'university_students' || $this->enrolledCourseIds($user)->contains($course->course_id);
    }
}
