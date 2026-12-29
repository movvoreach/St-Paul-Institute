<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Services\EnrollmentTermService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Reconciliation list: enrollments that are not linked to an academic year / semester.
 * Nothing is filled in automatically — the page shows the term that contains the
 * enrollment date as a hint only, and an administrator decides.
 */
class EnrollmentTermController extends Controller
{
    public function index(EnrollmentTermService $terms): View
    {
        $rows = $terms->needsReview()
            ->with(['student:student_id,student_code,first_name,last_name,first_name_latin,last_name_latin', 'course:course_id,course_code,course_name', 'academicYear', 'semester'])
            ->orderBy('enrollment_date')->get()
            ->map(fn ($e) => ['enrollment' => $e, 'hint' => $terms->semesterFor($e->enrollment_date)]);

        return view('enrollments.terms', [
            'rows' => $rows,
            'semesters' => Semester::with('academicYear')->orderByDesc('start_date')->get(),
            'linked' => \App\Models\Enrollment::whereNotNull('academic_year_id')->whereNotNull('semester_id')->count(),
        ]);
    }

    public function assign(Request $request, EnrollmentTermService $terms): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_ids' => ['required', 'array', 'min:1', 'max:500'],
            'enrollment_ids.*' => ['integer', 'exists:enrollments,enrollment_id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,semester_id'],
            'note' => ['nullable', 'string', 'max:300'],
        ], ['enrollment_ids.required' => __('សូមជ្រើសរើសការចុះឈ្មោះយ៉ាងហោចណាស់មួយ។')]);

        $semester = Semester::with('academicYear')->findOrFail($data['semester_id']);
        $n = $terms->assign(collect($data['enrollment_ids']), $semester, $request->user(), $data['note'] ?? null);

        return back()->with('success', __('បានភ្ជាប់ការចុះឈ្មោះ :n ទៅ :label។', ['n' => $n, 'label' => $semester->label]));
    }
}
