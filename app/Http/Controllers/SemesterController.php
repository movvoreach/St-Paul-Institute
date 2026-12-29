<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Semesters (terms) inside each academic year. */
class SemesterController extends Controller
{
    public function index(Request $request): View
    {
        $years = AcademicYear::orderByDesc('start_date')->get();
        if (config('demo.auto_fill_enabled')) {
            $years->load('semesters:semester_id,academic_year_id,start_date,end_date');
        }
        $yearId = $request->integer('academic_year_id') ?: null;

        $semesters = Semester::with('academicYear')->withCount(['enrollments', 'events'])
            ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
            ->orderByDesc('start_date')->get();

        return view('semesters.index', [
            'years' => $years,
            'yearId' => $yearId,
            'semesters' => $semesters,
            'current' => Semester::with('academicYear')->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->first(),
            'yearsWithout' => $years->filter(fn ($y) => ! Semester::where('academic_year_id', $y->academic_year_id)->exists()),
        ]);
    }

    private function validated(Request $request, ?Semester $semester = null): array
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,academic_year_id'],
            'semester_name' => ['required', 'string', 'max:100',
                Rule::unique('semesters')->where('academic_year_id', $request->input('academic_year_id'))->ignore($semester?->semester_id, 'semester_id')],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ], [], ['semester_name' => __('ឈ្មោះឆមាស'), 'start_date' => __('ថ្ងៃចាប់ផ្ដើម'), 'end_date' => __('ថ្ងៃបញ្ចប់')]);

        $year = AcademicYear::find($data['academic_year_id']);
        if ($year->start_date && $year->end_date && ($data['start_date'] < $year->start_date || $data['end_date'] > $year->end_date)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'start_date' => __('ឆមាសត្រូវស្ថិតក្នុងឆ្នាំសិក្សា :year_name (:start_date — :end_date)។', ['year_name' => $year->year_name, 'start_date' => $year->start_date, 'end_date' => $year->end_date]),
            ]);
        }
        $overlap = Semester::where('academic_year_id', $data['academic_year_id'])
            ->when($semester, fn ($q) => $q->whereKeyNot($semester->semester_id))
            ->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->first();
        if ($overlap) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'start_date' => __('កាលបរិច្ឆេទជាន់គ្នាជាមួយ :semester_name។', ['semester_name' => $overlap->semester_name]),
            ]);
        }

        return $data;
    }

    public function store(Request $request): RedirectResponse
    {
        $semester = Semester::create($this->validated($request) + ['is_active' => false]);
        AuditLog::record('semester.created', $semester, 'Created '.$semester->label, null, $semester->only(['semester_name', 'start_date', 'end_date']));

        return redirect()->route('semesters.index', ['academic_year_id' => $semester->academic_year_id])->with('success', __('បានបង្កើត ').$semester->semester_name.__('។'));
    }

    public function update(Request $request, Semester $semester): RedirectResponse
    {
        $old = $semester->only(['academic_year_id', 'semester_name', 'start_date', 'end_date']);
        $data = $this->validated($request, $semester);
        if ($semester->enrollments()->exists() && (int) $data['academic_year_id'] !== (int) $semester->academic_year_id) {
            return back()->withErrors(['academic_year_id' => __('ឆមាសនេះមានការចុះឈ្មោះរួចហើយ — មិនអាចប្ដូរឆ្នាំសិក្សាបានទេ។')]);
        }
        $semester->update($data);
        AuditLog::record('semester.updated', $semester, 'Updated '.$semester->label, $old, $semester->only(array_keys($old)));

        return back()->with('success', __('បានកែប្រែ ').$semester->semester_name.__('។'));
    }

    /** Make this the current semester (only one active at a time). */
    public function activate(Semester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester) {
            Semester::whereKeyNot($semester->semester_id)->where('is_active', true)->update(['is_active' => false]);
            $semester->update(['is_active' => true]);
        });
        AuditLog::record('semester.activated', $semester, 'Set '.$semester->label.' as the active semester');

        return back()->with('success', $semester->label.__(' ជាឆមាសសកម្មឥឡូវនេះ។'));
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        if ($semester->enrollments()->exists() || $semester->events()->exists()) {
            return back()->withErrors(['semester' => __('ឆមាសនេះមានការចុះឈ្មោះ ឬព្រឹត្តិការណ៍ — មិនអាចលុបបានទេ ដើម្បីការពារប្រវត្តិសិក្សា។')]);
        }
        AuditLog::record('semester.deleted', $semester, 'Deleted '.$semester->label, $semester->only(['semester_name', 'start_date', 'end_date']));
        $semester->delete();

        return back()->with('success', __('បានលុបឆមាស។'));
    }
}
