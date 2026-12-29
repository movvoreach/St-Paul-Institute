<?php

namespace Database\Seeders;

use App\Models\ContentLesson;
use App\Models\Enrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo homework, quizzes, submissions, attempts and lesson progress. Safe to re-run.
 */
class LearningSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('email', 'teacher@example.com')->first();
        $demo = User::where('email', 'student@example.com')->first();
        if (! $teacher || ! $demo) {
            return;
        }

        // PostgreSQL sequences can advance across rolled-back test transactions.
        $courseIds = \App\Models\Course::pluck('course_id', 'course_code');
        $courseKey = static fn (int $number) => $courseIds['CRS-'.(100 + $number)];

        // Give the demo student a realistic timetable of 4 courses.
        $demoStudent = Student::where('email', $demo->email)->first();
        if ($demoStudent) {
            foreach ([2, 3, 6, 7] as $courseId) {
                Enrollment::firstOrCreate(
                    ['student_id' => $demoStudent->student_id, 'course_id' => $courseKey($courseId)],
                    ['enrollment_date' => now()->subMonths(2)->toDateString(), 'status' => 'studying', 'note' => 'Demo enrollment'],
                );
            }
        }

        // ------------------------------------------------------------------ Homework
        $homework = [
            [2, 'Build a Laravel REST API for a Library', 'បង្កើត REST API សម្រាប់បណ្ណាល័យ', "Create CRUD endpoints for books and authors.\n\n1. Use Form Requests for validation\n2. Return API Resources\n3. Protect write routes with Sanctum\n\nSubmit a GitHub link or a ZIP of your project.", 4, 100],
            [2, 'Vue 3 Composition API: Todo App', 'កម្មវិធី Todo ជាមួយ Vue 3', "Rebuild the todo app using <script setup>, ref() and computed(). Persist items in localStorage.", -3, 50],
            [3, 'Normalize a School Database to 3NF', 'ធ្វើ Normalization ដល់ 3NF', "Given the attached spreadsheet of student records, design tables in third normal form and draw the ER diagram.", 6, 100],
            [3, 'Write 10 SQL JOIN Queries', 'សរសេរ SQL JOIN ១០', "Answer each question with one SQL query using INNER, LEFT and self joins. Paste your SQL in the answer box.", -8, 40],
            [6, 'Design a Microservice Contract', 'រចនា API Contract', "Write an OpenAPI 3 spec for an Orders service with authentication, pagination and error format.", 10, 100],
            [7, 'Flutter Profile Screen UI', 'រចនា Profile Screen ក្នុង Flutter', "Recreate the provided profile design using Material 3 widgets. Upload screenshots for light and dark mode.", 2, 60],
            [7, 'State Management with Provider', 'State Management ជាមួយ Provider', "Refactor the counter app to use ChangeNotifier and Provider. Explain in 5 lines why this is better than setState for shared state.", -12, 30],
        ];

        $hwModels = [];
        foreach ($homework as [$course, $title, $kh, $text, $dueDays, $points]) {
            $hwModels[] = Homework::updateOrCreate(['title' => $title], [
                'course_id' => $courseKey($course), 'created_by' => $teacher->id, 'title_kh' => $kh,
                'instructions' => $text, 'due_at' => now('Asia/Phnom_Penh')->addDays($dueDays)->setTime(23, 59)->utc(),
                'max_points' => $points, 'is_published' => true,
            ]);
        }

        // Demo student: graded old work, one submitted, the rest to do.
        $this->submit($hwModels[1], $demo, 'Repo: github.com/demo/vue-todo — used ref, computed and watch for storage.', -4, 46, 'Clean composables. Add input validation next time.');
        $this->submit($hwModels[3], $demo, "SELECT s.name, c.course_name FROM students s JOIN enrollments e ...\n(10 queries attached)", -9, 34, 'Good joins; query 7 should use LEFT JOIN.');
        $this->submit($hwModels[6], $demo, 'Provider removes prop drilling and rebuilds only listeners.', -13, 27, 'Excellent explanation!');
        $this->submit($hwModels[5], $demo, 'Screenshots uploaded to Drive: light & dark mode.', 0);

        // Other students submit too, so teachers have something to grade.
        $others = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))
            ->where('id', '!=', $demo->id)->limit(6)->get();
        foreach ($others as $i => $s) {
            // Classmates must be enrolled in the course they hand work in for.
            $st = Student::where('email', $s->email)->first();
            foreach ($st ? ($i < 4 ? [2, 3] : [2]) : [] as $cid) {
                Enrollment::firstOrCreate(['student_id' => $st->student_id, 'course_id' => $courseKey($cid)],
                    ['enrollment_date' => now()->subMonths(2)->toDateString(), 'status' => 'studying', 'note' => 'Demo enrollment']);
            }
            $this->submit($hwModels[0], $s, "API done with Sanctum + Resources. Repo: github.com/{$s->id}/library-api", -1, $i % 2 ? 80 + $i * 2 : null, $i % 2 ? 'Nice structure.' : null);
            if ($i < 4) {
                $this->submit($hwModels[2], $s, 'ER diagram + 3NF tables attached.', -2);
            }
        }

        // ------------------------------------------------------------------ Quizzes
        $quizzes = [
            [2, 'Laravel Basics Check', 'តេស្តមូលដ្ឋាន Laravel', 8, 60, 5, [
                ['Which command creates a new controller?', ['php artisan make:controller', 'php artisan new:controller', 'composer controller', 'php make controller'], 0, '`make:controller` is the Artisan generator for controllers.'],
                ['Where are API routes defined by default?', ['routes/web.php', 'routes/api.php', 'app/Http/routes.php', 'config/routes.php'], 1, 'Stateless API routes live in routes/api.php.'],
                ['Which package provides simple token auth for SPAs and mobile apps?', ['Passport', 'Socialite', 'Sanctum', 'Horizon'], 2, 'Sanctum issues personal access tokens.'],
                ['What does Eloquent `firstOrCreate` do?', ['Always inserts', 'Finds a row or inserts it', 'Deletes duplicates', 'Updates every row'], 1, 'It searches by the given attributes and creates the record if missing.'],
                ['Which class validates incoming request data cleanly?', ['FormRequest', 'Middleware', 'ServiceProvider', 'Seeder'], 0, 'Form Request classes keep validation out of controllers.'],
            ]],
            [3, 'SQL Joins & Indexes', 'SQL Joins និង Index', 10, 70, 7, [
                ['Which JOIN returns all rows from the left table?', ['INNER JOIN', 'LEFT JOIN', 'CROSS JOIN', 'RIGHT JOIN'], 1, 'LEFT JOIN keeps every row of the left table.'],
                ['An index mainly speeds up…', ['INSERTs', 'Reads that filter or sort', 'Backups', 'Schema changes'], 1, 'Indexes help WHERE/ORDER BY lookups, at a write cost.'],
                ['3NF removes…', ['Repeating groups only', 'Transitive dependencies', 'Primary keys', 'Foreign keys'], 1, 'Third normal form removes transitive dependencies on the key.'],
                ['Which keyword removes duplicate rows?', ['UNIQUE', 'DISTINCT', 'GROUP', 'ONLY'], 1, 'SELECT DISTINCT removes duplicates in the result.'],
            ]],
            [7, 'Flutter Widgets Quiz', 'តេស្ត Flutter Widgets', 6, 60, 3, [
                ['Which widget lays out children vertically?', ['Row', 'Column', 'Stack', 'Wrap'], 1, 'Column arranges children on the vertical axis.'],
                ['Which widget is used for state that changes?', ['StatelessWidget', 'StatefulWidget', 'InheritedWidget', 'Container'], 1, 'StatefulWidget owns a mutable State object.'],
                ['What does `setState` do?', ['Saves to disk', 'Schedules a rebuild', 'Navigates', 'Disposes the widget'], 1, 'It marks the widget dirty so build() runs again.'],
                ['Which widget makes a child take remaining space in a Row?', ['Expanded', 'Padding', 'Center', 'SizedBox'], 0, 'Expanded fills the remaining main-axis space.'],
                ['Material 3 is enabled with…', ['useMaterial3: true', 'material: 3', 'M3()', 'ThemeData.v3'], 0, 'ThemeData(useMaterial3: true).'],
            ]],
            [6, 'REST API Design', 'ការរចនា REST API', 8, 60, 12, [
                ['Which HTTP status means "created"?', ['200', '201', '204', '302'], 1, '201 Created after a successful POST.'],
                ['Which method should be idempotent?', ['POST', 'PUT', 'PATCH only', 'CONNECT'], 1, 'PUT replaces a resource; repeating it has the same effect.'],
                ['A 422 response usually means…', ['Server crash', 'Validation failed', 'Not found', 'Rate limited'], 1, 'Unprocessable Entity: the data failed validation.'],
            ]],
        ];

        foreach ($quizzes as [$course, $title, $kh, $minutes, $pass, $dueDays, $questions]) {
            $quiz = Quiz::updateOrCreate(['title' => $title], [
                'course_id' => $courseKey($course), 'created_by' => $teacher->id, 'title_kh' => $kh,
                'description' => 'Check your understanding. You can retake it to improve your best score.',
                'time_limit_minutes' => $minutes, 'pass_percent' => $pass,
                'due_at' => now('Asia/Phnom_Penh')->addDays($dueDays)->setTime(23, 59)->utc(), 'is_published' => true,
            ]);
            $quiz->questions()->delete();
            foreach ($questions as $i => [$q, $opts, $correct, $why]) {
                $quiz->questions()->create(['question' => $q, 'options' => $opts, 'correct_index' => $correct,
                    'explanation' => $why, 'points' => 1, 'position' => $i]);
            }
        }

        // Attempts: demo student finished two quizzes; classmates have results for teachers.
        $laravel = Quiz::where('title', 'Laravel Basics Check')->first();
        $flutter = Quiz::where('title', 'Flutter Widgets Quiz')->first();
        QuizAttempt::where('user_id', $demo->id)->delete();
        $this->attempt($laravel, $demo, 4, -6);
        $this->attempt($flutter, $demo, 3, -2);
        $this->attempt($flutter, $demo, 5, -1);
        foreach ($others as $i => $s) {
            QuizAttempt::where('user_id', $s->id)->delete();
            $this->attempt($laravel, $s, 2 + ($i % 4), -$i);
        }

        // ------------------------------------------------------------------ Lesson progress
        LessonProgress::where('user_id', $demo->id)->delete();
        $daysAgo = [0, 1, 1, 2, 3, 3, 5, 6, 8, 9];
        foreach ([2 => 7, 3 => 4, 6 => 2, 7 => 5] as $courseId => $count) {
            $courseId = $courseKey($courseId);
            $lessons = ContentLesson::where('course_id', $courseId)->orderBy('position')->limit($count)->get();
            foreach ($lessons as $i => $lesson) {
                LessonProgress::create([
                    'user_id' => $demo->id, 'course_id' => $courseId, 'content_lesson_id' => $lesson->content_lesson_id,
                    'status' => 'completed', 'completed_at' => now()->subDays($daysAgo[$i % count($daysAgo)])->setTime(19, 0),
                ]);
            }
        }
    }

    private function submit(Homework $h, User $u, string $text, int $daysAgo, ?int $grade = null, ?string $feedback = null): void
    {
        $at = now('Asia/Phnom_Penh')->addDays($daysAgo)->setTime(20, 30)->utc();
        HomeworkSubmission::updateOrCreate(['homework_id' => $h->id, 'user_id' => $u->id], [
            'answer_text' => $text,
            'status' => $grade !== null ? 'graded' : ($h->due_at && $at->gt($h->due_at) ? 'late' : 'submitted'),
            'grade' => $grade, 'feedback' => $feedback,
            'submitted_at' => $at, 'graded_at' => $grade !== null ? $at->copy()->addDay() : null,
        ]);
    }

    private function attempt(?Quiz $quiz, User $u, int $correct, int $daysAgo): void
    {
        if (! $quiz) {
            return;
        }
        $questions = $quiz->questions()->get();
        $answers = [];
        foreach ($questions as $i => $q) {
            $answers[$q->id] = $i < $correct ? $q->correct_index : ($q->correct_index + 1) % count($q->options);
        }
        $total = $questions->sum('points');
        $score = min($correct, $questions->count());
        $percent = $total ? (int) round($score / $total * 100) : 0;
        $a = QuizAttempt::create([
            'quiz_id' => $quiz->id, 'user_id' => $u->id, 'score' => $score, 'total_points' => $total,
            'percent' => $percent, 'passed' => $percent >= $quiz->pass_percent, 'answers' => $answers,
            'duration_seconds' => 180 + $correct * 20,
        ]);
        $a->created_at = $a->updated_at = now()->addDays($daysAgo)->setTime(18, 15);
        $a->save();
    }
}
