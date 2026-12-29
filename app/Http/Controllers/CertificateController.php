<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\CertificateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin: issued certificates (list, print, issue earned ones, revoke / reinstate) + public verification page. */
class CertificateController extends Controller
{
    public function __construct(private readonly CertificateService $certificates) {}

    public function index(Request $request): View
    {
        $filters = $request->only('q', 'course_id', 'status');

        $list = Certificate::query()
            ->when($filters['course_id'] ?? null, fn ($q, $id) => $q->where('course_id', $id))
            ->when(in_array($filters['status'] ?? null, ['valid', 'revoked'], true), fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('student_name', 'like', "%{$s}%")
                ->orWhere('student_code', 'like', "%{$s}%")->orWhere('certificate_no', 'like', "%{$s}%")
                ->orWhere('verification_code', 'like', "%{$s}%")))
            ->latest('issued_at')->latest('certificate_id')
            ->paginate(20)->withQueryString();

        // Earned but not yet issued (completed enrolments without a certificate).
        $waiting = Enrollment::with(['student', 'course'])
            ->where('status', 'completed')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('certificates')
                ->whereColumn('certificates.student_id', 'enrollments.student_id')
                ->whereColumn('certificates.course_id', 'enrollments.course_id'))
            ->limit(50)->get()
            ->filter(fn ($e) => $e->course?->isApproved());

        return view('certificates.index', [
            'certificates' => $list,
            'filters' => $filters,
            'courses' => Course::orderBy('course_code')->get(['course_id', 'course_code', 'course_name']),
            'courseId' => $filters['course_id'] ?? null,
            'waiting' => $waiting,
            'stats' => [
                'total' => Certificate::count(),
                'valid' => Certificate::where('status', 'valid')->count(),
                'revoked' => Certificate::where('status', 'revoked')->count(),
                'month' => Certificate::where('issued_at', '>=', now()->startOfMonth())->count(),
            ],
        ]);
    }

    /** Printable certificate with its QR code. */
    public function show(Certificate $certificate): View
    {
        return view('certificates.show', ['certificate' => $certificate, 'qr' => $certificate->qrSvg(140)]);
    }

    /** Issue certificates for eligible enrolments (one or all waiting). */
    public function issue(Request $request): RedirectResponse
    {
        $data = $request->validate(['enrollment_id' => ['nullable', 'integer', 'exists:enrollments,enrollment_id']]);
        $enrollments = Enrollment::with(['student', 'course'])
            ->when($data['enrollment_id'] ?? null, fn ($q, $id) => $q->whereKey($id), fn ($q) => $q->where('status', 'completed'))
            ->get();

        $issued = $enrollments->map(fn ($e) => Certificate::where('student_id', $e->student_id)->where('course_id', $e->course_id)->exists()
            ? null : $this->certificates->issue($e, $request->user()))->filter();

        if (($data['enrollment_id'] ?? null) && $issued->isEmpty()) {
            return back()->withErrors(['certificate' => __('និស្សិតនេះមិនទាន់បំពេញលក្ខខណ្ឌទទួលវិញ្ញាបនបត្រទេ (មេរៀនមិនទាន់ចប់ ឬវគ្គមិនទាន់អនុម័ត)។')]);
        }

        return back()->with('success', __('បានចេញវិញ្ញាបនបត្រ ').$issued->count().__(' ច្បាប់។'));
    }

    public function revoke(Request $request, Certificate $certificate): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [
            'reason.required' => __('សូមបញ្ចូលមូលហេតុនៃការដកហូត។'),
        ]);
        $this->certificates->revoke($certificate, $request->user(), $data['reason']);

        return back()->with('success', __('បានដកហូតវិញ្ញាបនបត្រ ').$certificate->certificate_no.__('។'));
    }

    public function reinstate(Request $request, Certificate $certificate): RedirectResponse
    {
        $this->certificates->reinstate($certificate, $request->user());

        return back()->with('success', __('បានស្ដារវិញ្ញាបនបត្រ ').$certificate->certificate_no.__(' វិញ។'));
    }

    /** Public page opened from the QR code — no sign-in needed. */
    public function verify(string $code): View
    {
        $certificate = Certificate::where('verification_code', strtoupper($code))->first();

        return view('certificates.verify', ['certificate' => $certificate, 'code' => $code]);
    }
}
