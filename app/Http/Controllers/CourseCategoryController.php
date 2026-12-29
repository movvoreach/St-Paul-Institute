<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseCategoryRequest;
use App\Http\Requests\UpdateCourseCategoryRequest;
use App\Models\CourseCategory;
use App\Services\CourseCategoryService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseCategoryController extends Controller
{
    public function __construct(private readonly CourseCategoryService $courseCategoryService)
    {
    }

    public function index(Request $request): View
    {
        $courseCategories = $this->courseCategoryService->getAll();

        return view('course_categories.index', compact('courseCategories'));
    }

    public function create(): View
    {
        $categoryCode = $this->courseCategoryService->generateCode();
        $existingCategories = $this->existingCategories();

        return view('course_categories.create', compact('categoryCode', 'existingCategories'));
    }

    public function store(StoreCourseCategoryRequest $request): RedirectResponse
    {
        $this->courseCategoryService->create($request->validated());

        return redirect()
            ->route('course-categories.index')
            ->with('success', __('បានបង្កើតប្រភេទវគ្គសិក្សាដោយជោគជ័យ។'));
    }

    public function edit(CourseCategory $courseCategory): View
    {
        $courseCategory->loadCount('courses');
        $existingCategories = $this->existingCategories($courseCategory->course_category_id);

        return view('course_categories.edit', compact('courseCategory', 'existingCategories'));
    }

    public function update(UpdateCourseCategoryRequest $request, CourseCategory $courseCategory): RedirectResponse
    {
        $this->courseCategoryService->update($courseCategory, $request->validated());

        return redirect()
            ->route('course-categories.index')
            ->with('success', __('បានកែប្រែប្រភេទវគ្គសិក្សាដោយជោគជ័យ។'));
    }

    public function destroy(CourseCategory $courseCategory): RedirectResponse
    {
        try {
            $this->courseCategoryService->delete($courseCategory);
        } catch (QueryException) {
            return redirect()
                ->route('course-categories.index')
                ->with('error', __('មិនអាចលុបបានទេ ព្រោះមានវគ្គសិក្សាកំពុងប្រើប្រភេទនេះ។'));
        }

        return redirect()
            ->route('course-categories.index')
            ->with('success', __('បានលុបប្រភេទវគ្គសិក្សាដោយជោគជ័យ។'));
    }

    /** Other categories, for the side list and the live "name already used" check. */
    private function existingCategories(?int $exceptId = null)
    {
        return CourseCategory::query()
            ->when($exceptId, fn ($q) => $q->where('course_category_id', '!=', $exceptId))
            ->withCount('courses')
            ->orderBy('category_name')
            ->get(['course_category_id', 'category_code', 'category_name']);
    }
}
