<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AdminCoursePicker;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Web admin: quizzes & exams — list with results, detail per quiz, delete. (Quizzes are built in the teacher app.) */
class ExamController extends Controller
{
    use AdminCoursePicker;

    public function index(Request $request)
    {
        $request->validate(['course_id' => ['nullable', 'integer']]);
        $courses = $this->pickerCourses($request);
        $courseId = $request->integer('course_id') ?: null;
        abort_if($courseId && ! $courses->contains('course_id', $courseId), 403);

        $quizzes = Quiz::with('course:course_id,course_code,course_name')->withCount('questions')
            ->whereIn('course_id', $courseId ? [$courseId] : $courses->pluck('course_id'))
            ->latest()->get();

        // Best attempt per student per quiz → averages and pass counts.
        $best = QuizAttempt::whereIn('quiz_id', $quizzes->pluck('id'))
            ->select('quiz_id', 'user_id', DB::raw('max(percent) as best'), DB::raw('count(*) as tries'))
            ->groupBy('quiz_id', 'user_id')->get()->groupBy('quiz_id');
        $enrolled = Enrollment::whereIn('course_id', $quizzes->pluck('course_id')->unique())
            ->select('course_id', DB::raw('count(distinct student_id) as n'))->groupBy('course_id')->pluck('n', 'course_id');

        $rows = $quizzes->map(function (Quiz $q) use ($best, $enrolled) {
            $b = $best[$q->id] ?? collect();

            return [
                'quiz' => $q,
                'students' => $b->count(),
                'enrolled' => (int) ($enrolled[$q->course_id] ?? 0),
                'attempts' => (int) $b->sum('tries'),
                'avg' => $b->count() ? (int) round($b->avg('best')) : null,
                'passed' => $b->filter(fn ($x) => $x->best >= $q->pass_percent)->count(),
            ];
        });

        $taken = $rows->where('students', '>', 0);

        return view('exams.index', [
            'courses' => $courses,
            'courseId' => $courseId,
            'rows' => $rows,
            'stats' => [
                'total' => $rows->count(),
                'attempts' => $rows->sum('attempts'),
                'avg' => $taken->count() ? (int) round($taken->avg('avg')) : null,
                'pass_rate' => $taken->sum('students') ? (int) round($taken->sum('passed') / $taken->sum('students') * 100) : null,
            ],
        ]);
    }

    public function show(Request $request, Quiz $quiz)
    {
        abort_unless($this->pickerCourses($request)->contains('course_id', $quiz->course_id), 403);
        $quiz->load(['course', 'questions' => fn ($q) => $q->orderBy('position')]);

        $attempts = QuizAttempt::where('quiz_id', $quiz->id)->latest()->get();
        $users = User::whereIn('id', $attempts->pluck('user_id')->unique())->get()->keyBy('id');

        // Per student: best %, tries, last attempt.
        $results = $attempts->groupBy('user_id')->map(function ($list, $userId) use ($users, $quiz) {
            $bestAttempt = $list->sortByDesc('percent')->first();

            return [
                'name' => $this->personName($users[$userId] ?? null),
                'email' => $users[$userId]->email ?? '',
                'best' => (int) $bestAttempt->percent,
                'score' => $bestAttempt->score.'/'.$bestAttempt->total_points,
                'tries' => $list->count(),
                'passed' => $bestAttempt->percent >= $quiz->pass_percent,
                'last' => $list->max('created_at'),
            ];
        })->sortByDesc('best')->values();

        // How many attempts got each question right.
        $questionStats = $quiz->questions->mapWithKeys(function ($question) use ($attempts) {
            $answered = $attempts->filter(fn ($a) => array_key_exists($question->id, (array) $a->answers) || array_key_exists((string) $question->id, (array) $a->answers));
            $right = $answered->filter(fn ($a) => (int) (((array) $a->answers)[$question->id] ?? ((array) $a->answers)[(string) $question->id] ?? -1) === $question->correct_index);

            return [$question->id => ['answered' => $answered->count(), 'rate' => $answered->count() ? (int) round($right->count() / $answered->count() * 100) : null]];
        });

        return view('exams.show', compact('quiz', 'results', 'questionStats'));
    }

    public function destroy(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        abort_unless($this->isAdmin($user) || $quiz->created_by === $user->id, 403, 'Only the author or an admin can delete this quiz.');
        $title = $quiz->title;
        abort_if($quiz->attempts()->exists(), 409, 'Quiz has attempts.');
        $quiz->delete();

        return redirect()->route('exams.index')->with('success', __('បានលុបតេស្ត «:title»។', ['title' => $title]));
    }
}
