<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AdminCoursePicker;
use App\Models\ContentLesson;
use App\Models\Enrollment;
use App\Models\HomeworkSubmission;
use App\Models\LessonProgress;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Web admin: learning progress — all courses overview, or every student in one course. */
class ProgressController extends Controller
{
    use AdminCoursePicker;

    public function index(Request $request)
    {
        $request->validate(['course_id' => ['nullable', 'integer']]);
        $courses = $this->pickerCourses($request);
        $courseId = $request->integer('course_id') ?: null;
        abort_if($courseId && ! $courses->contains('course_id', $courseId), 403);

        return $courseId
            ? $this->course($courses, $courses->firstWhere('course_id', $courseId))
            : $this->overview($courses);
    }

    /** One row per course: students, lessons, average completion, finished students. */
    private function overview($courses)
    {
        $ids = $courses->pluck('course_id');
        $lessons = ContentLesson::whereIn('course_id', $ids)->where('visibility', 'visible')
            ->select('course_id', DB::raw('count(*) as n'))->groupBy('course_id')->pluck('n', 'course_id');
        $students = Enrollment::whereIn('course_id', $ids)->select('course_id', DB::raw('count(distinct student_id) as n'))->groupBy('course_id')->pluck('n', 'course_id');
        $done = LessonProgress::whereIn('course_id', $ids)->where('status', 'completed')
            ->select('course_id', 'user_id', DB::raw('count(*) as n'), DB::raw('max(completed_at) as last'))->groupBy('course_id', 'user_id')->get()->groupBy('course_id');

        $rows = $courses->map(function ($c) use ($lessons, $students, $done) {
            $total = (int) ($lessons[$c->course_id] ?? 0);
            $size = (int) ($students[$c->course_id] ?? 0);
            $perUser = $done[$c->course_id] ?? collect();
            // Students with no progress count as 0%.
            $sum = $total ? $perUser->sum(fn ($u) => min(100, $u->n / $total * 100)) : 0;

            return [
                'course' => $c, 'lessons' => $total, 'students' => $size,
                'avg' => $size && $total ? (int) round($sum / $size) : null,
                'finished' => $total ? $perUser->filter(fn ($u) => $u->n >= $total)->count() : 0,
                'active' => $perUser->filter(fn ($u) => $u->last && now()->subDays(7)->lte($u->last))->count(),
                'last' => $perUser->max('last'),
            ];
        })->filter(fn ($r) => $r['students'] > 0)->sortByDesc('avg')->values();

        return view('progress.index', [
            'courses' => $courses, 'course' => null, 'rows' => $rows, 'students' => collect(),
            'stats' => [
                'courses' => $rows->count(),
                'students' => $rows->sum('students'),
                'avg' => $rows->whereNotNull('avg')->count() ? (int) round($rows->whereNotNull('avg')->avg('avg')) : null,
                'finished' => $rows->sum('finished'),
                'active' => $rows->sum('active'),
            ],
        ]);
    }

    /** Every student in one course: lessons done, last activity, quiz and homework activity. */
    private function course($courses, $course)
    {
        $lessonIds = ContentLesson::where('course_id', $course->course_id)->where('visibility', 'visible')->pluck('content_lesson_id');
        $total = $lessonIds->count();
        $students = Student::whereIn('student_id', Enrollment::where('course_id', $course->course_id)->pluck('student_id'))
            ->orderBy('first_name_latin')->orderBy('first_name')->get();
        $users = User::whereIn('email', $students->pluck('email')->filter())->pluck('id', 'email');

        $progress = LessonProgress::whereIn('content_lesson_id', $lessonIds)->where('status', 'completed')
            ->select('user_id', DB::raw('count(*) as n'), DB::raw('max(completed_at) as last'))->groupBy('user_id')->get()->keyBy('user_id');
        $quiz = QuizAttempt::join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')->where('quizzes.course_id', $course->course_id)
            ->select('quiz_attempts.user_id', DB::raw('avg(quiz_attempts.percent) as avg'))->groupBy('quiz_attempts.user_id')->pluck('avg', 'user_id');
        $homework = HomeworkSubmission::join('homeworks', 'homeworks.id', '=', 'homework_submissions.homework_id')->where('homeworks.course_id', $course->course_id)
            ->select('homework_submissions.user_id', DB::raw('count(*) as n'))->groupBy('homework_submissions.user_id')->pluck('n', 'user_id');
        $homeworkTotal = DB::table('homeworks')->where('course_id', $course->course_id)->count();

        $rows = $students->map(function (Student $s) use ($users, $progress, $quiz, $homework, $total, $homeworkTotal) {
            $uid = $users[$s->email] ?? null;
            $p = $uid ? ($progress[$uid] ?? null) : null;
            $doneCount = min($total, (int) ($p->n ?? 0));

            return [
                'code' => $s->student_code,
                'name' => trim(($s->first_name_latin ?? '').' '.($s->last_name_latin ?? '')) ?: trim($s->first_name.' '.$s->last_name),
                'name_kh' => trim($s->first_name.' '.$s->last_name),
                'done' => $doneCount, 'total' => $total,
                'percent' => $total ? (int) round($doneCount / $total * 100) : 0,
                'last' => $p->last ?? null,
                'quiz' => $uid && isset($quiz[$uid]) ? (int) round($quiz[$uid]) : null,
                'homework' => $uid ? (int) ($homework[$uid] ?? 0) : 0,
                'homework_total' => $homeworkTotal,
                'has_account' => (bool) $uid,
            ];
        })->sortByDesc('percent')->values();

        return view('progress.index', [
            'courses' => $courses, 'course' => $course, 'rows' => collect(), 'students' => $rows,
            'stats' => [
                'students' => $rows->count(), 'lessons' => $total,
                'avg' => $rows->count() ? (int) round($rows->avg('percent')) : null,
                'finished' => $rows->where('percent', 100)->count(),
                'not_started' => $rows->where('done', 0)->count(),
            ],
        ]);
    }
}
