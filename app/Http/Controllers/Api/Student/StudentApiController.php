<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StudentApiController extends Controller
{
    use ScopesCourseAccess;

    public function __construct(private readonly StudentService $studentService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return StudentResource::collection(
            $this->studentService->getAll(null, $this->scopedCourseIds($request->user()))
        );
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = $this->studentService->create($request->validated());
        return (new StudentResource($student))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Student $student): StudentResource
    {
        abort_unless($this->canSeeStudent($request->user(), $student), 404);

        return new StudentResource($student);
    }

    public function update(UpdateStudentRequest $request, Student $student): StudentResource
    {
        $this->studentService->update($student, $request->validated());
        return new StudentResource($student->fresh());
    }

    /** Archives the student; their enrollments, attendance and results are kept. */
    public function destroy(Request $request, Student $student): JsonResponse
    {
        $this->studentService->archive($student, $request->user());

        return response()->json([
            'message' => 'Student archived. Their academic history is kept and they can be restored.',
        ]);
    }
}
