<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\TranscriptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in student's own academic record for the web portal: program, year level,
 * results per year / semester, GPA, CGPA and credits — the same rules as the official transcript.
 * Scores of courses not yet finalized are marked provisional.
 */
class MyResultsApiController extends Controller
{
    public function index(Request $request, TranscriptService $transcripts): JsonResponse
    {
        $student = Student::where('email', $request->user()->email)->first();
        if (! $student) {
            return response()->json(['data' => null, 'message' => 'No student record is linked to this account.']);
        }

        $t = $transcripts->forStudents(collect([$student]))->first();

        $terms = collect($t['years'])->flatMap(fn ($year) => collect($year['semesters'])->map(fn ($sem) => [
            'year' => $year['name'],
            'semester' => $sem['name'],
            'gpa' => $sem['gpa'] ?? null,
            'cgpa' => $sem['cgpa'] ?? null,
            'credits_earned' => $sem['credits_earned'] ?? null,
            'courses' => collect($sem['rows'])->map(fn ($r) => [
                'course_id' => $r['course_id'],
                'code' => $r['code'],
                'name' => $r['name'],
                'credits' => $r['credits'],
                'score' => $r['score'],
                'letter' => $r['letter'],
                'points' => $r['points'],
                'passed' => $r['passed'],
                'finalized' => $r['finalized'],
                'state' => $r['state'],
            ])->values(),
        ]))->values();

        return response()->json(['data' => [
            'student' => [
                'code' => $student->student_code,
                'name' => $student->full_name,
                'program' => $t['program']?->department_name ?? $t['department']?->department_name,
                'faculty' => $t['faculty']?->faculty_name,
                'year_level' => $t['year_level'],
                'admission_year' => $t['admission_year'],
            ],
            'summary' => $t['summary'],
            'terms' => $terms,
            'pass_mark' => \App\Support\GradingPolicy::PASS_MARK,
            'grade_points' => config('academic.grade_points'),
        ]]);
    }
}
