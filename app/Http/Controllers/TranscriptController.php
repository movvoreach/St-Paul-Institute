<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Models\Course;
use App\Models\Student;
use App\Services\TranscriptService;
use App\Support\StudentFilters;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Official academic transcripts (read-only): one student, selected students, or every
 * student matching the Students-page filters (e.g. everyone enrolled in a course).
 * Requires `transcripts.print`; a transcript is an official document, so only users
 * who can see a student's whole record (not course-scoped teachers) may print it.
 */
class TranscriptController extends Controller
{
    use ScopesCourseAccess;

    public function __construct(private readonly TranscriptService $transcripts) {}

    public function show(Request $request, Student $student): View
    {
        $this->authorizePrinting($request);

        return $this->render($this->transcripts->forStudents(collect([$student])), [
            'heading' => 'Academic Transcript · '.$student->student_code,
            'fileName' => 'Transcript-'.$student->student_code,
            'backUrl' => route('students.show', $student),
            'autoPrint' => $request->boolean('print'),
        ]);
    }

    /**
     * Bulk: `student_ids[]` (selected rows) or `all=1` (everyone matching the filters).
     * `course_id` in the filters marks that course on every transcript.
     */
    public function bulk(Request $request): View
    {
        $this->authorizePrinting($request);
        $limit = (int) config('academic.bulk_print_limit', 200);

        $filters = StudentFilters::from($request);
        $request->validate([
            'all' => ['nullable', 'boolean'],
            'student_ids' => ['required_without:all', 'array', 'max:'.$limit],
            'student_ids.*' => ['integer', Rule::exists('students', 'student_id')], // duplicates are merged below
        ], [
            'student_ids.required_without' => 'Select at least one student.',
            'student_ids.max' => "At most {$limit} transcripts can be printed at once.",
        ]);

        $query = $request->boolean('all')
            ? StudentFilters::query($filters)
            : Student::whereIn('student_id', array_unique(array_map('intval', $request->input('student_ids', []))));

        $count = (clone $query)->count();
        abort_if($count === 0, 422, 'No students match the selection.');
        abort_if($count > $limit, 422, "{$count} students selected; at most {$limit} transcripts can be printed at once. Narrow the filters.");

        $students = $query->orderBy('student_code')->get();
        $focus = isset($filters['course_id']) ? Course::find($filters['course_id']) : null;

        return $this->render($this->transcripts->forStudents($students, $focus), [
            'heading' => $focus ? "Transcripts · {$focus->course_code} {$focus->course_name}" : 'Academic Transcripts',
            'fileName' => 'Transcripts-'.($focus?->course_code ?? 'selected').'-'.now()->format('Ymd'),
            'backUrl' => route('students.index', $filters),
            'autoPrint' => $request->boolean('print'),
        ]);
    }

    private function authorizePrinting(Request $request): void
    {
        $user = $request->user();
        abort_unless($user->hasPermission('transcripts.print') && $this->scopedCourseIds($user) === null, 403,
            'You are not allowed to print official transcripts.');
    }

    private function render($transcripts, array $meta): View
    {
        return view('transcripts.print', $meta + [
            'transcripts' => $transcripts,
            'issuedAt' => now(),
        ]);
    }
}
