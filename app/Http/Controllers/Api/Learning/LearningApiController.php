<?php

namespace App\Http\Controllers\Api\Learning;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Homework, quizzes and learning progress for students, teachers and admins.
 *
 *  - Students see work for the courses they are enrolled in.
 *  - Teachers see/create work for the courses they teach (or all courses if none assigned yet).
 *  - Admins see everything.
 */
class LearningApiController extends Controller
{
    use ScopesCourseAccess;

    private function courseInfo(?Course $c): ?array
    {
        return $c ? [
            'id' => $c->course_id,
            'code' => $c->course_code,
            'name' => $c->course_name,
            'thumbnail_url' => $c->thumbnail_url,
        ] : null;
    }

    private function studentCount(int $courseId): int
    {
        return Enrollment::where('course_id', $courseId)->distinct('student_id')->count('student_id');
    }

    private function signedFile(string $route, int $id): string
    {
        return URL::temporarySignedRoute($route, now()->addHours(2), ['id' => $id]);
    }

    // ---------------------------------------------------------------------
    // Summary / progress dashboard
    // ---------------------------------------------------------------------

    public function summary(Request $request): JsonResponse
    {
        $u = $request->user();
        $courseIds = $this->activeEnrolledCourseIds($u);
        $now = now();

        $courses = Course::whereIn('course_id', $courseIds)->get()->map(function (Course $c) use ($u) {
            $progress = \App\Services\LearningProgress::forCourse($c, $u);
            $info = $this->courseInfo($c);
            $info['total_lessons'] = $progress['total_lessons'];
            $info['completed_lessons'] = $progress['completed_count'];
            $info['percent'] = $progress['percentage'];

            return $info;
        })->values();

        $homeworks = Homework::with('course')->where('is_published', true)->whereIn('course_id', $courseIds)->get();
        $subs = HomeworkSubmission::where('user_id', $u->id)->get()->keyBy('homework_id');

        $hw = ['todo' => 0, 'overdue' => 0, 'submitted' => 0, 'graded' => 0];
        $gradePercents = [];
        foreach ($homeworks as $h) {
            $s = $subs->get($h->id);
            if (! $s) {
                $h->due_at && $h->due_at->lt($now) ? $hw['overdue']++ : $hw['todo']++;
            } elseif ($s->status === 'graded') {
                $hw['graded']++;
                if ($h->max_points > 0) {
                    $gradePercents[] = $s->grade / $h->max_points * 100;
                }
            } else {
                $hw['submitted']++;
            }
        }

        $quizzes = Quiz::with('course')->where('is_published', true)->whereIn('course_id', $courseIds)->get();
        $best = QuizAttempt::where('user_id', $u->id)
            ->select('quiz_id', DB::raw('max(percent) as best'))->groupBy('quiz_id')->pluck('best', 'quiz_id');

        // Upcoming deadlines (homework not submitted + quizzes not attempted)
        $upcoming = collect();
        foreach ($homeworks as $h) {
            if (! $subs->has($h->id) && $h->due_at) {
                $upcoming->push(['type' => 'homework', 'id' => $h->id, 'title' => $h->title,
                    'course' => $h->course?->course_name, 'due_at' => $h->due_at->toIso8601String(),
                    'overdue' => $h->due_at->lt($now)]);
            }
        }
        foreach ($quizzes as $q) {
            if (! $best->has($q->id)) {
                $upcoming->push(['type' => 'quiz', 'id' => $q->id, 'title' => $q->title,
                    'course' => $q->course?->course_name, 'due_at' => optional($q->due_at)->toIso8601String(),
                    'overdue' => $q->due_at ? $q->due_at->lt($now) : false]);
            }
        }
        $upcoming = $upcoming->sortBy(fn ($i) => $i['due_at'] ?? '9999')->values()->take(6);

        // Activity per day (lessons completed, homework submitted, quizzes taken)
        $since = $now->copy()->startOfDay()->subDays(29);
        $days = collect()
            ->merge(LessonProgress::where('user_id', $u->id)->where('completed_at', '>=', $since)->pluck('completed_at'))
            ->merge(HomeworkSubmission::where('user_id', $u->id)->where('submitted_at', '>=', $since)->pluck('submitted_at'))
            ->merge(QuizAttempt::where('user_id', $u->id)->where('created_at', '>=', $since)->pluck('created_at'))
            ->filter()
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->countBy();

        $week = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $now->copy()->subDays($i);
            $week[] = ['day' => $d->format('D'), 'date' => $d->toDateString(), 'count' => (int) ($days[$d->toDateString()] ?? 0)];
        }

        $streak = 0;
        $cursor = $now->copy();
        if (! isset($days[$cursor->toDateString()])) {
            $cursor->subDay(); // today not done yet: streak can still continue from yesterday
        }
        while (isset($days[$cursor->toDateString()])) {
            $streak++;
            $cursor->subDay();
        }

        // Recent results
        $recent = HomeworkSubmission::with('homework.course')->where('user_id', $u->id)->where('status', 'graded')
            ->latest('graded_at')->limit(5)->get()->toBase()->map(fn ($s) => [
                'type' => 'homework', 'title' => $s->homework?->title, 'course' => $s->homework?->course?->course_name,
                'score' => $s->grade, 'max' => $s->homework?->max_points,
                'percent' => $s->homework && $s->homework->max_points ? (int) round($s->grade / $s->homework->max_points * 100) : 0,
                'date' => optional($s->graded_at)->toIso8601String(),
            ])
            ->merge(QuizAttempt::with('quiz.course')->where('user_id', $u->id)->latest()->limit(5)->get()->map(fn ($a) => [
                'type' => 'quiz', 'title' => $a->quiz?->title, 'course' => $a->quiz?->course?->course_name,
                'score' => $a->score, 'max' => $a->total_points, 'percent' => $a->percent,
                'date' => $a->created_at->toIso8601String(),
            ]))
            ->sortByDesc('date')->values()->take(6);

        $quizPercents = $best->values()->map(fn ($v) => (float) $v);

        return response()->json(['data' => [
            'overall_percent' => $courses->count() ? (int) round($courses->avg('percent')) : 0,
            'courses' => $courses,
            'homework' => $hw + [
                'total' => $homeworks->count(),
                'average_grade' => count($gradePercents) ? (int) round(array_sum($gradePercents) / count($gradePercents)) : null,
            ],
            'quizzes' => [
                'total' => $quizzes->count(),
                'completed' => $best->count(),
                'average_percent' => $quizPercents->count() ? (int) round($quizPercents->avg()) : null,
            ],
            'streak_days' => $streak,
            'week_activity' => $week,
            'upcoming' => $upcoming,
            'recent_results' => $recent,
        ]]);
    }

    /** Courses the current user can assign work to (teacher/admin) or is enrolled in (student). */
    public function myCourses(Request $request): JsonResponse
    {
        $courses = $this->scopeCourses(Course::query(), $request->user())->orderBy('course_name')->get()
            ->map(fn ($c) => $this->courseInfo($c));

        return response()->json(['data' => $courses]);
    }

    // ---------------------------------------------------------------------
    // Homework
    // ---------------------------------------------------------------------

    private function homeworkRow(Homework $h, User $u, ?HomeworkSubmission $mine = null): array
    {
        $now = now();
        $row = [
            'id' => $h->id,
            'title' => $h->title,
            'title_kh' => $h->title_kh,
            'instructions' => $h->instructions,
            'allow_late' => $h->allow_late,
            'due_at' => optional($h->due_at)->toIso8601String(),
            'max_points' => $h->max_points,
            'course' => $this->courseInfo($h->course),
            'author' => $h->author?->name,
            'attachment_name' => $h->attachment_name,
            'attachment_url' => $h->attachment_path ? $this->signedFile('api.homework.attachment', $h->id) : null,
            'created_at' => $h->created_at->toIso8601String(),
        ];

        if ($this->isStaff($u)) {
            $row['submissions_count'] = $h->submissions_count ?? $h->submissions()->count();
            $row['graded_count'] = $h->graded_count ?? $h->submissions()->where('status', 'graded')->count();
            $row['students_count'] = $this->studentCount($h->course_id);
            $row['state'] = $h->due_at && $h->due_at->lt($now) ? 'closed' : 'open';
        } else {
            $row['my_submission'] = $mine ? $this->submissionRow($mine, $h) : null;
            $row['state'] = $mine
                ? ($mine->status === 'graded' ? 'graded' : 'submitted')
                : ($h->due_at && $h->due_at->lt($now) ? 'overdue' : 'todo');
        }

        return $row;
    }

    private function submissionRow(HomeworkSubmission $s, ?Homework $h = null): array
    {
        $latin = trim(($s->user?->first_name_latin ?? '').' '.($s->user?->last_name_latin ?? ''));

        return [
            'id' => $s->id,
            'homework_id' => $s->homework_id,
            'student' => $s->user ? ['id' => $s->user->id, 'name' => $latin ?: $s->user->name, 'email' => $s->user->email] : null,
            'answer_text' => $s->answer_text,
            'file_name' => $s->file_name,
            'file_url' => $s->file_path ? $this->signedFile('api.homework.submission.file', $s->id) : null,
            'status' => $s->status,
            'grade' => $s->grade,
            'max_points' => $h?->max_points ?? $s->homework?->max_points,
            'feedback' => $s->feedback,
            'submitted_at' => optional($s->submitted_at)->toIso8601String(),
            'graded_at' => optional($s->graded_at)->toIso8601String(),
        ];
    }

    public function homeworkIndex(Request $request): JsonResponse
    {
        $u = $request->user();
        $query = $this->scopeCourses(Homework::with(['course', 'author']), $u)->orderBy('due_at');

        if ($this->isStaff($u)) {
            $query->withCount(['submissions', 'submissions as graded_count' => fn ($q) => $q->where('status', 'graded')]);
            $rows = $query->get()->map(fn ($h) => $this->homeworkRow($h, $u));
        } else {
            $subs = HomeworkSubmission::where('user_id', $u->id)->get()->keyBy('homework_id');
            $rows = $query->whereIn('course_id', $this->activeEnrolledCourseIds($u))->where('is_published', true)->get()->map(fn ($h) => $this->homeworkRow($h, $u, $subs->get($h->id)));
        }

        return response()->json(['data' => $rows->values()]);
    }

    public function homeworkShow(Request $request, int $id): JsonResponse
    {
        $u = $request->user();
        $h = Homework::with(['course', 'author'])->findOrFail($id);
        $ids = $this->courseIdsFor($u);
        abort_unless($ids === null || $ids->contains($h->course_id) || $h->created_by === $u->id, 403);

        abort_unless($this->isStaff($u) || ($h->is_published && $this->canStudyCourse($u, $h->course)), 403);
        if ($this->isStaff($u)) {
            $row = $this->homeworkRow($h, $u);
            $row['submissions'] = $h->submissions()->with('user')->latest('submitted_at')->get()
                ->map(fn ($s) => $this->submissionRow($s, $h))->values();
        } else {
            $row = $this->homeworkRow($h, $u, HomeworkSubmission::where('homework_id', $id)->where('user_id', $u->id)->first());
        }

        return response()->json(['data' => $row]);
    }

    public function homeworkStore(Request $request): JsonResponse
    {
        $u = $request->user();
        $v = $request->validate([
            'course_id' => 'required|exists:courses,course_id',
            'title' => 'required|string|max:255',
            'title_kh' => 'nullable|string|max:255',
            'instructions' => 'nullable|string',
            'due_at' => 'nullable|date',
            'max_points' => 'nullable|integer|min:1|max:1000',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,png,jpg,jpeg,zip|max:51200',
            'allow_late' => 'sometimes|boolean',
        ]);
        abort_unless($this->canManageCourse($u, (int) $v['course_id']), 403);

        $data = collect($v)->except('attachment')->all();
        $data['created_by'] = $u->id;
        $data['max_points'] = $data['max_points'] ?? 100;
        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('homework/attachments');
            $data['attachment_name'] = $request->file('attachment')->getClientOriginalName();
        }

        $h = Homework::create($data)->refresh()->load('course', 'author');

        return response()->json(['message' => 'Homework assigned.', 'data' => $this->homeworkRow($h, $u)], 201);
    }

    public function homeworkDestroy(Request $request, int $id): JsonResponse
    {
        $u = $request->user();
        $h = Homework::findOrFail($id);
        abort_unless($this->isAdmin($u) || $h->created_by === $u->id, 403, 'Only the author or an admin can delete this homework.');
        abort_if($h->submissions()->exists(), 409, 'Assignment has submissions.');
        $paths = $h->submissions()->pluck('file_path')->push($h->attachment_path)->filter()->all();
        Storage::delete($paths);
        $h->delete();

        return response()->json(['message' => 'Homework deleted.']);
    }

    public function homeworkSubmit(Request $request, int $id): JsonResponse
    {
        $u = $request->user();
        $h = Homework::findOrFail($id);
        abort_unless(!$u->isStaff() && $h->is_published && $this->canStudyCourse($u, $h->course), 403);
        abort_if(!$h->allow_late && $h->due_at?->isPast(), 422, 'This assignment is closed.');

        $v = $request->validate([
            'answer_text' => 'nullable|string|max:20000|required_without:file',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,png,jpg,jpeg,zip|max:51200|required_without:answer_text',
        ]);

        $s = DB::transaction(function () use ($id, $u, $h, $v, $request) {
        Homework::lockForUpdate()->findOrFail($id);
        $existing = HomeworkSubmission::where('homework_id', $id)->where('user_id', $u->id)->lockForUpdate()->first();
        abort_if($existing && $existing->status === 'graded', 422, 'This homework has already been graded.');

        $data = [
            'answer_text' => $v['answer_text'] ?? $existing?->answer_text,
            'status' => $h->due_at && $h->due_at->lt(now()) ? 'late' : 'submitted',
            'submitted_at' => now(),
        ];
        if ($request->hasFile('file')) {
            if ($existing?->file_path) {
                DB::afterCommit(fn () => Storage::delete($existing->file_path));
            }
            $data['file_path'] = $request->file('file')->store('homework/submissions');
            $data['file_name'] = $request->file('file')->getClientOriginalName();
        }

        return HomeworkSubmission::updateOrCreate(['homework_id' => $id, 'user_id' => $u->id], $data);
        });
        \App\Services\CourseWorkCompletion::record($h->course_id, $u->id, 'assignment');

        return response()->json(['message' => 'Homework submitted.', 'data' => $this->submissionRow($s->load('user'), $h)], 201);
    }

    public function submissionGrade(Request $request, int $id): JsonResponse
    {
        $u = $request->user();
        $s = HomeworkSubmission::with(['homework', 'user'])->findOrFail($id);
        abort_unless($this->canManageCourse($u, $s->homework->course_id), 403);

        $v = $request->validate([
            'grade' => 'required|integer|min:0|max:'.$s->homework->max_points,
            'feedback' => 'nullable|string|max:5000',
        ]);

        $s->update(['grade' => $v['grade'], 'feedback' => $v['feedback'] ?? null, 'status' => 'graded', 'graded_at' => now()]);

        return response()->json(['message' => 'Grade saved.', 'data' => $this->submissionRow($s, $s->homework)]);
    }

    public function homeworkAttachment(int $id): StreamedResponse
    {
        $h = Homework::findOrFail($id);
        abort_unless($h->attachment_path && Storage::exists($h->attachment_path), 404);

        return Storage::download($h->attachment_path, $h->attachment_name);
    }

    public function submissionFile(int $id): StreamedResponse
    {
        $s = HomeworkSubmission::findOrFail($id);
        abort_unless($s->file_path && Storage::exists($s->file_path), 404);

        return Storage::download($s->file_path, $s->file_name);
    }

    // ---------------------------------------------------------------------
    // Quizzes
    // ---------------------------------------------------------------------

    private function quizRow(Quiz $q, User $u): array
    {
        $row = [
            'id' => $q->id,
            'title' => $q->title,
            'title_kh' => $q->title_kh,
            'description' => $q->description,
            'course' => $this->courseInfo($q->course),
            'time_limit_minutes' => $q->time_limit_minutes,
            'pass_percent' => $q->pass_percent,
            'due_at' => optional($q->due_at)->toIso8601String(),
            'question_count' => $q->questions_count ?? $q->questions()->count(),
            'total_points' => (int) $q->questions()->sum('points'),
        ];

        if ($this->isStaff($u)) {
            $attempts = $q->attempts();
            $row['attempts_count'] = $attempts->count();
            $row['students_attempted'] = $q->attempts()->distinct('user_id')->count('user_id');
            $row['average_percent'] = $row['attempts_count'] ? (int) round($q->attempts()->avg('percent')) : null;
            $row['students_count'] = $this->studentCount($q->course_id);
        } else {
            $mine = $q->attempts()->where('user_id', $u->id);
            $row['attempts_count'] = $mine->count();
            $row['best_percent'] = $row['attempts_count'] ? (int) $q->attempts()->where('user_id', $u->id)->max('percent') : null;
            $row['passed'] = $row['best_percent'] !== null && $row['best_percent'] >= $q->pass_percent;
        }

        return $row;
    }

    public function quizIndex(Request $request): JsonResponse
    {
        $u = $request->user();
        $query = $this->scopeCourses(Quiz::with('course')->withCount('questions'), $u)->latest();
        if (! $this->isStaff($u)) {
            $query->whereIn('course_id', $this->activeEnrolledCourseIds($u))->where('is_published', true);
        }

        return response()->json(['data' => $query->get()->map(fn ($q) => $this->quizRow($q, $u))->values()]);
    }

    public function quizShow(Request $request, int $id): JsonResponse
    {
        $u = $request->user();
        $q = Quiz::with(['course', 'questions'])->withCount('questions')->findOrFail($id);
        $ids = $this->courseIdsFor($u);
        abort_unless($ids === null || $ids->contains($q->course_id) || $q->created_by === $u->id, 403);

        $staff = $this->isStaff($u);
        $row = $this->quizRow($q, $u);
        if (!$staff) {
            abort_unless($q->is_published && $this->canStudyCourse($u, $q->course), 403);
            abort_if($q->due_at?->isPast(), 422, 'Quiz is closed.');
            if ($request->boolean('preview')) {
                return response()->json(['data' => $row + ['questions' => $q->questions->map->only(['id'])]]);
            }
            // Legacy clients open via GET. Refreshing resumes the same clock.
            $key = ['quiz_id' => $q->id, 'user_id' => $u->id];
            DB::table('quiz_sessions')->insertOrIgnore($key + ['started_at' => now()]);
            $start = DB::table('quiz_sessions')->where($key)->value('started_at');
            $row['seconds_left'] = max(0, strtotime($start) + 60 * $q->time_limit_minutes - now()->timestamp);
        }
        // Students never receive the correct answers before submitting.
        $row['questions'] = $q->questions->map(fn ($qq) => array_filter([
            'id' => $qq->id,
            'question' => $qq->question,
            'kind' => $qq->kind,
            'answer_text' => $staff ? $qq->answer_text : null,
            'options' => $qq->options,
            'points' => $qq->points,
            'correct_index' => $staff ? $qq->correct_index : null,
            'explanation' => $staff ? $qq->explanation : null,
        ], fn ($v) => $v !== null))->values();

        return response()->json(['data' => $row]);
    }

    public function bank(Request $request, Course $course): JsonResponse
    {
        \Illuminate\Support\Facades\Gate::authorize('update', $course);
        $request->validate(['page'=>'integer|min:1', 'q'=>'nullable|string|max:100']);
        $questions = DB::table('quiz_questions')->whereIn('quiz_id', Quiz::whereCourseId($course->getKey())->select('id'))
            ->when($request->filled('q'), fn ($b) => $b->whereLike('question', '%'.$request->input('q').'%'))
            ->orderByDesc('id')->paginate(20);
        $questions->through(function ($row) {
            $row->options = json_decode($row->options, true);
            return $row;
        });
        return response()->json($questions);
    }

    public function quizStore(Request $request): JsonResponse
    {
        $u = $request->user();
        $v = $request->validate([
            'course_id' => 'required|exists:courses,course_id',
            'title' => 'required|string|max:255',
            'title_kh' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'time_limit_minutes' => 'nullable|integer|min:1|max:240',
            'pass_percent' => 'nullable|integer|min:1|max:100',
            'due_at' => 'nullable|date',
            'questions' => 'required|array|min:1|max:100',
            'questions.*.question' => 'required|string|max:2000',
            'questions.*.kind' => 'sometimes|in:choice,boolean,short',
            'questions.*.answer_text' => 'required_if:questions.*.kind,short|nullable|string|max:500',
            'questions.*.options' => 'sometimes|array|list|min:2|max:6',
            'questions.*.options.*' => 'required|string|max:500',
            'questions.*.correct_index' => 'sometimes|integer|min:0',
            'questions.*.explanation' => 'nullable|string',
            'questions.*.points' => 'nullable|integer|min:1|max:100',
        ]);
        abort_unless($this->canManageCourse($u, (int) $v['course_id']), 403);

        foreach ($v['questions'] as $i => $qq) {
            if (($qq['kind'] ?? '') === 'short') {
                $v['questions'][$i]['options'] = [];
                $v['questions'][$i]['correct_index'] = 0;
                continue;
            }
            if (($qq['kind'] ?? '') === 'boolean') {
                $qq['options'] = $v['questions'][$i]['options'] = ['True','False'];
            }
            if (!isset($qq['correct_index'], $qq['options']) || $qq['correct_index'] >= count($qq['options'])) {
                return response()->json(['message' => 'Question '.($i + 1).': the correct answer must be one of the options.',
                    'errors' => ["questions.$i.correct_index" => ['Invalid correct answer.']]], 422);
            }
        }

        $quiz = DB::transaction(function () use ($v, $u) {
            $quiz = Quiz::create(collect($v)->except('questions')->all() + [
                'created_by' => $u->id,
                'time_limit_minutes' => $v['time_limit_minutes'] ?? 10,
                'pass_percent' => $v['pass_percent'] ?? 60,
            ]);
            foreach ($v['questions'] as $i => $qq) {
                $quiz->questions()->create($qq + ['position' => $i, 'points' => $qq['points'] ?? 1]);
            }

            return $quiz;
        });

        return response()->json(['message' => 'Quiz created.', 'data' => $this->quizRow($quiz->load('course'), $u)], 201);
    }

    public function quizDestroy(Request $request, int $id): JsonResponse
    {
        $u = $request->user();
        $q = Quiz::findOrFail($id);
        abort_unless($this->isAdmin($u) || $q->created_by === $u->id, 403, 'Only the author or an admin can delete this quiz.');
        abort_if($q->attempts()->exists(), 409, 'Quiz has attempts.');
        $q->delete();

        return response()->json(['message' => 'Quiz deleted.']);
    }

    public function quizAttempt(Request $request, int $id): JsonResponse
    {
        $u = $request->user();
        $q = Quiz::with('questions', 'course')->findOrFail($id);
        abort_unless(!$u->isStaff() && $q->is_published && $this->canStudyCourse($u, $q->course), 403);
        abort_if($q->due_at?->isPast(), 422, 'Quiz is closed.');

        $v = $request->validate([
            'answers' => 'present|array',
            'answers.*.question_id' => ['required','integer','distinct',\Illuminate\Validation\Rule::in($q->questions->modelKeys())],
            'answers.*.text' => 'nullable|string|max:500',
            'answers.*.selected_index' => 'nullable|integer|min:0',
            'duration_seconds' => 'nullable|integer|min:0',
        ]);

        $answers = collect($v['answers'])->keyBy('question_id');
        $selected = collect();
        $score = 0;
        $total = 0;
        $review = [];
        foreach ($q->questions as $qq) {
            $short = $qq->kind === 'short';
            $pick = $answers->get($qq->id)[$short ? 'text' : 'selected_index'] ?? null;
            abort_if(!$short && $pick !== null && $pick >= count($qq->options), 422, 'Invalid choice.');
            $selected->put($qq->id, $pick);
            $correct = $pick !== null && ($short
                ? mb_strtolower(trim($pick)) === mb_strtolower(trim($qq->answer_text))
                : (int) $pick === $qq->correct_index);
            $total += $qq->points;
            $score += $correct ? $qq->points : 0;
            $review[] = [
                'question_id' => $qq->id,
                'question' => $qq->question,
                'options' => $qq->options,
                'selected_index' => $short ? null : $pick,
                'text' => $short ? $pick : null,
                'correct_index' => $qq->correct_index,
                'is_correct' => $correct,
                'explanation' => $qq->explanation,
                'points' => $qq->points,
            ];
        }
        $percent = $total ? (int) round($score / $total * 100) : 0;

        $attempt = DB::transaction(function () use ($q, $u, $score, $total, $percent, $selected) {
            $clock = DB::table('quiz_sessions')->where(['user_id'=>$u->id, 'quiz_id'=>$q->id]);
            $start = (clone $clock)->lockForUpdate()->value('started_at');
            abort_unless($start, 422, 'Start the quiz first.');
            $seconds = now()->timestamp - strtotime($start);
            $clock->delete();
            if ($seconds > $q->time_limit_minutes * 60 + 5) return null;
            return QuizAttempt::create([
            'quiz_id' => $q->id,
            'user_id' => $u->id,
            'score' => $score,
            'total_points' => $total,
            'percent' => $percent,
            'passed' => $percent >= $q->pass_percent,
            'answers' => $selected->all(),
            'duration_seconds' => $seconds,
            ]);
        });
        abort_unless($attempt, 422, 'Time expired. Start another attempt.');

        if ($attempt->passed) {
            \App\Services\CourseWorkCompletion::record($q->course_id, $u->id, 'quiz');
        }
        $best = (int) QuizAttempt::where('quiz_id', $q->id)->where('user_id', $u->id)->max('percent');

        return response()->json(['data' => [
            'attempt_id' => $attempt->id,
            'score' => $score,
            'total_points' => $total,
            'percent' => $percent,
            'passed' => $attempt->passed,
            'pass_percent' => $q->pass_percent,
            'best_percent' => $best,
            'review' => $review,
        ]], 201);
    }

    public function quizResults(Request $request, int $id): JsonResponse
    {
        $u = $request->user();
        $q = Quiz::findOrFail($id);
        abort_unless($this->canManageCourse($u, $q->course_id), 403);

        $rows = QuizAttempt::with('user')->where('quiz_id', $id)->latest()->get()
            ->groupBy('user_id')
            ->map(function ($attempts) {
                $best = $attempts->sortByDesc('percent')->first();
                $usr = $best->user;
                $latin = trim(($usr?->first_name_latin ?? '').' '.($usr?->last_name_latin ?? ''));

                return [
                    'student' => ['id' => $usr?->id, 'name' => $latin ?: $usr?->name, 'email' => $usr?->email],
                    'attempts' => $attempts->count(),
                    'best_percent' => $best->percent,
                    'best_score' => $best->score,
                    'total_points' => $best->total_points,
                    'passed' => $best->passed,
                    'last_attempt_at' => $attempts->first()->created_at->toIso8601String(),
                ];
            })->sortByDesc('best_percent')->values();

        return response()->json(['data' => $rows]);
    }
}
