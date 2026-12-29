<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AdminCoursePicker;
use App\Models\Enrollment;
use App\Models\Homework;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Web admin: homework (assignments) — list, create, delete. Grading lives on the Scores page. */
class AssignmentController extends Controller
{
    use AdminCoursePicker;

    public function index(Request $request)
    {
        $request->validate(['course_id' => ['nullable', 'integer'], 'state' => ['nullable', 'in:open,closed']]);
        $courses = $this->pickerCourses($request);
        $courseId = $request->integer('course_id') ?: null;
        abort_if($courseId && ! $courses->contains('course_id', $courseId), 403);

        $homeworks = Homework::with(['course:course_id,course_code,course_name', 'author:id,name,first_name_latin,last_name_latin'])
            ->withCount(['submissions', 'submissions as graded_count' => fn ($q) => $q->where('status', 'graded')])
            ->withAvg(['submissions as avg_grade' => fn ($q) => $q->where('status', 'graded')], 'grade')
            ->whereIn('course_id', $courseId ? [$courseId] : $courses->pluck('course_id'))
            ->when($request->input('state') === 'open', fn ($q) => $q->where(fn ($w) => $w->whereNull('due_at')->orWhere('due_at', '>=', now())))
            ->when($request->input('state') === 'closed', fn ($q) => $q->where('due_at', '<', now()))
            ->orderByRaw('due_at is null')->orderByDesc('due_at')
            ->get();

        $enrolled = Enrollment::whereIn('course_id', $homeworks->pluck('course_id')->unique())
            ->select('course_id', DB::raw('count(distinct student_id) as n'))->groupBy('course_id')->pluck('n', 'course_id');

        $stats = [
            'total' => $homeworks->count(),
            'open' => $homeworks->filter(fn ($h) => ! $h->due_at || $h->due_at->isFuture())->count(),
            'submissions' => $homeworks->sum('submissions_count'),
            'to_grade' => $homeworks->sum(fn ($h) => $h->submissions_count - $h->graded_count),
        ];

        return view('assignments.index', [
            'courses' => $courses,
            'courseId' => $courseId,
            'state' => $request->input('state'),
            'homeworks' => $homeworks,
            'enrolled' => $enrolled,
            'stats' => $stats,
            'personName' => fn ($u) => $this->personName($u),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,course_id'],
            'title' => ['required', 'string', 'max:255'],
            'title_kh' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'due_at' => ['nullable', 'date', 'after:now'],
            'max_points' => ['required', 'integer', 'min:1', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,png,jpg,jpeg,zip', 'max:51200'],
        ]);
        abort_unless($this->canManageCourse($request->user(), (int) $data['course_id']), 403, 'This is not one of your classes.');

        $row = collect($data)->except('attachment')->all() + ['created_by' => $request->user()->id, 'is_published' => true];
        if ($request->hasFile('attachment')) {
            $row['attachment_path'] = $request->file('attachment')->store('homework/attachments');
            $row['attachment_name'] = $request->file('attachment')->getClientOriginalName();
        }
        $homework = Homework::create($row);

        return redirect()->route('assignments.index', ['course_id' => $homework->course_id])
            ->with('success', __('បានបង្កើតកិច្ចការ «:title» ✓', ['title' => $homework->title]));
    }

    public function destroy(Request $request, Homework $homework)
    {
        $user = $request->user();
        abort_unless($this->isAdmin($user) || $homework->created_by === $user->id, 403, 'Only the author or an admin can delete this homework.');

        abort_if($homework->submissions()->exists(), 409, 'Assignment has submissions.');
        Storage::delete($homework->submissions()->pluck('file_path')->push($homework->attachment_path)->filter()->all());
        $title = $homework->title;
        $homework->delete();

        return back()->with('success', __('បានលុបកិច្ចការ «:title»។', ['title' => $title]));
    }
}
