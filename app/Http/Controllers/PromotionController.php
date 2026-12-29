<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Student;
use App\Models\StudentPromotion;
use App\Services\PromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Move students to the next year level (with history), by program and year level. */
class PromotionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'department_id' => ['nullable', 'integer'],
            'year_level' => ['nullable', 'integer', 'between:1,5'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $students = Student::query()->notArchived()->with(['program:department_id,department_name', 'admissionYear:academic_year_id,year_name'])
            ->withCount(['enrollments as finalized_count' => fn ($q) => $q->whereNotNull('result_finalized_at')])
            ->withCount(['enrollments as failed_count' => fn ($q) => $q->whereNotNull('result_finalized_at')->where('final_score', '<', \App\Support\GradingPolicy::PASS_MARK)])
            ->when($filters['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))
            ->when($filters['year_level'] ?? null, fn ($q, $l) => $q->where('year_level', $l))
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('student_code', 'like', "%{$s}%")
                ->orWhere('first_name', 'like', "%{$s}%")->orWhere('last_name', 'like', "%{$s}%")
                ->orWhere('first_name_latin', 'like', "%{$s}%")->orWhere('last_name_latin', 'like', "%{$s}%")))
            ->orderBy('year_level')->orderBy('student_code')
            ->paginate(50)->withQueryString();

        $levels = Student::notArchived()->selectRaw('year_level, count(*) as n')->groupBy('year_level')->pluck('n', 'year_level');

        return view('promotions.index', [
            'students' => $students,
            'filters' => $filters,
            'programs' => Department::orderBy('department_name')->get(['department_id', 'department_name']),
            'years' => AcademicYear::orderByDesc('start_date')->get(['academic_year_id', 'year_name', 'is_active']),
            'levels' => $levels,
            'history' => StudentPromotion::with(['student:student_id,student_code,first_name,last_name,first_name_latin,last_name_latin', 'promoter:id,name'])
                ->latest('created_at')->limit(10)->get(),
        ]);
    }

    public function store(Request $request, PromotionService $promotions): RedirectResponse
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1', 'max:500'],
            'student_ids.*' => ['integer', 'exists:students,student_id'],
            'to_level' => ['required', 'integer', Rule::in(array_keys(Student::YEAR_LEVELS))],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,academic_year_id'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['student_ids.required' => __('សូមជ្រើសរើសនិស្សិតយ៉ាងហោចណាស់ម្នាក់។')]);

        $r = $promotions->promote(Student::whereIn('student_id', $data['student_ids'])->get(), (int) $data['to_level'],
            $request->user(), $data['academic_year_id'] ?? null, $data['note'] ?? null);

        return back()->with('success', __('បានដំឡើងឆ្នាំ :promoted នាក់ទៅ ', ['promoted' => $r['promoted']]).__(Student::YEAR_LEVELS[$data['to_level']])
            .($r['skipped'] ? __(' · រំលង :skipped នាក់ (មិនទាន់កំណត់ឆ្នាំ ឬនៅឆ្នាំនោះរួចហើយ)', ['skipped' => $r['skipped']]) : '').__('។'));
    }
}
