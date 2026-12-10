<?php

namespace App\Http\Controllers\Api\Course;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Student;
use App\Services\CertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in learner's certificates. Earned certificates are issued (stored) the
 * first time they are listed; each has a number and a QR code linking to the public
 * verification page. Field names of the old computed records are kept for the app.
 */
class CertificateApiController extends Controller
{
    public function __construct(private readonly CertificateService $certificates) {}

    public function index(Request $request): JsonResponse
    {
        $student = Student::where('email', $request->user()->email)->first();
        if (! $student) {
            return response()->json(['data' => []]);
        }

        return response()->json(['data' => $this->certificates->syncForStudent($student)
            ->map(fn (Certificate $c) => $this->present($c, false))->values()]);
    }

    /** {id} is the course id (as before). */
    public function show(Request $request, int $id): JsonResponse
    {
        $student = Student::where('email', $request->user()->email)->first();
        $certificate = $student ? $this->certificates->syncForStudent($student)->firstWhere('course_id', $id) : null;
        abort_unless($certificate, 404, 'No certificate for this course.');

        return response()->json(['data' => $this->present($certificate, true)]);
    }

    /** Public: GET /api/certificates/verify/{code} */
    public function verify(string $code): JsonResponse
    {
        $c = Certificate::where('verification_code', strtoupper($code))->first();
        if (! $c) {
            return response()->json(['valid' => false, 'message' => 'No certificate with this code.'], 404);
        }

        return response()->json([
            'valid' => $c->isValid(),
            'status' => $c->status,
            'certificate_no' => $c->certificate_no,
            'student_name' => $c->student_name,
            'course_code' => $c->course_code,
            'course_title' => $c->course_name,
            'issue_date' => $c->issued_at->toIso8601String(),
            'completed_at' => $c->completed_at?->toIso8601String(),
            'revoked_at' => $c->revoked_at?->toIso8601String(),
        ]);
    }

    private function present(Certificate $c, bool $withQr): array
    {
        return [
            'id' => $c->course_id,
            'certificate_id' => $c->certificate_id,
            'course_id' => $c->course_id,
            'course_code' => $c->course_code,
            'course_title' => $c->course_name,
            'student_name' => $c->student_name,
            'total_lessons' => $c->lessons_completed,
            'completed_lessons' => $c->lessons_completed,
            'issue_date' => $c->issued_at->toIso8601String(),
            'completed_at' => $c->completed_at?->toIso8601String(),
            'credential_id' => $c->certificate_no,
            'certificate_no' => $c->certificate_no,
            'verification_code' => $c->verification_code,
            'verify_url' => $c->verifyUrl(),
            'status' => $c->status,
            'qr_svg' => $withQr ? $c->qrSvg(150) : null,
        ];
    }
}
