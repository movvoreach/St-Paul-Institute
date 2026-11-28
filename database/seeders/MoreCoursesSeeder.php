<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 12 extra courses from database/seeders/media/courses.json, each with:
 *  - a generated thumbnail, 3 chapters and 4 lessons per chapter
 *  - one real teaching video per chapter (media/lessons/*.mp4, made by
 *    make_lesson_videos.swift), stored on the public disk and registered in
 *    media_assets so it also appears in the Media library
 *  - enrolments, lesson progress, a homework with submissions, a quiz built
 *    from the chapter key points, attempts and 4 weeks of attendance.
 * Everything is written to the configured database (MySQL).
 */
class MoreCoursesSeeder extends DemoContentSeeder
{
    public function run(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        $spec = json_decode(file_get_contents(database_path('seeders/media/courses.json')), true);
        if (DB::table('courses')->where('course_code', $spec[0]['code'])->exists()) {
            $this->command?->info('More courses already seeded, skipping.');

            return;
        }

        mt_srand(301);
        $this->font = '/System/Library/Fonts/Supplemental/Arial.ttf';
        $this->fontBold = '/System/Library/Fonts/Supplemental/Arial Bold.ttf';
        $now = CarbonImmutable::now();
        $disk = Storage::disk('public');

        $teachers = DB::table('teachers')->join('users', 'users.email', '=', 'teachers.email')
            ->select('teachers.teacher_id', 'users.id as user_id')->orderBy('teachers.teacher_id')->get()->all();
        $students = DB::table('students')->join('users', 'users.email', '=', 'students.email')
            ->select('students.student_id', 'users.id as user_id', 'students.email')->orderBy('students.student_id')->get()->all();
        $rooms = DB::table('class_rooms')->pluck('class_room_id')->all();
        $year = DB::table('academic_years')->where('is_active', 1)->value('academic_year_id');
        $semester = DB::table('semesters')->where('is_active', 1)->value('semester_id');
        $admin = DB::table('users')->where('email', 'admin@example.com')->value('id');

        $videoCount = 0;
        foreach ($spec as $ci => $c) {
            [$c1, $c2] = $this->palettes[$c['palette'] % count($this->palettes)];
            $thumb = "courses/thumbnails/demo-{$c['code']}.png";
            $this->drawImage($thumb, 1170, 600, $c1, $c2, '', '');
            $teacher = $teachers[$ci % count($teachers)];

            $courseId = DB::table('courses')->insertGetId([
                'course_category_id' => $this->categoryId($c['category']),
                'course_code' => $c['code'], 'course_name' => $c['name'], 'course_type' => 'course',
                'description' => $c['description'], 'requirements' => 'A laptop and 3 hours per week.',
                'outcomes' => 'Understand the key ideas of '.$c['name'].' and finish a small project.',
                'price' => 0, 'is_sequential' => 0, 'in_app_purchase' => 0, 'access_days' => 365, 'drip_content' => 0,
                'meta_keywords' => Str::slug($c['name'], ','), 'meta_description' => $c['description'],
                'thumbnail_url' => 'storage/'.$thumb, 'visibility' => 'public',
                'created_at' => $now->subDays(40 - $ci), 'updated_at' => $now,
            ], 'course_id');
            DB::table('course_teacher')->insert(['course_id' => $courseId, 'teacher_id' => $teacher->teacher_id, 'created_at' => $now, 'updated_at' => $now]);

            $lessonIds = [];
            foreach ($c['chapters'] as $m => $ch) {
                $n = $m + 1;
                $chapterTitle = "Chapter {$n}: {$ch['title']}";
                $moduleId = DB::table('course_modules')->insertGetId([
                    'course_id' => $courseId, 'module_number' => $n, 'title' => $chapterTitle,
                    'description' => implode(', ', $ch['points']), 'created_at' => $now, 'updated_at' => $now,
                ], 'course_module_id');

                // Teaching video for this chapter -> public storage + media library.
                $file = "media/videos/{$c['code']}-ch{$n}.mp4";
                $src = database_path("seeders/media/lessons/{$c['code']}-ch{$n}.mp4");
                $videoUrl = null;
                if (is_file($src)) {
                    $disk->put($file, file_get_contents($src));
                    $thumbPath = null;
                    if (is_file($t = database_path("seeders/media/lesson_thumbs/{$c['code']}-ch{$n}.png"))) {
                        $thumbPath = "media/thumbnails/{$c['code']}-ch{$n}.png";
                        $disk->put($thumbPath, file_get_contents($t));
                    }
                    $mediaId = DB::table('media_assets')->insertGetId([
                        'title' => "{$c['name']} • {$chapterTitle}", 'title_kh' => "{$c['kh']} • ជំពូកទី {$n}",
                        'type' => 'video', 'file_url' => '', 'file_path' => $file, 'thumbnail_path' => $thumbPath,
                        'duration_seconds' => 10, 'file_size_bytes' => filesize($src), 'mime_type' => 'video/mp4',
                        'course_id' => $courseId, 'category' => 'lecture',
                        'description' => 'Key points: '.implode(' • ', $ch['points']).'.',
                        'author_name' => 'Teaching Team', 'uploaded_by' => $teacher->user_id,
                        'views_count' => mt_rand(15, 260), 'likes_count' => mt_rand(2, 60), 'is_featured' => $n === 1 && $ci % 3 === 0,
                        'created_at' => $now->subDays(30 - $ci), 'updated_at' => $now,
                    ]);
                    $videoUrl = "/api/media/{$mediaId}/file";
                    $videoCount++;
                }

                $lessons = [
                    ['lesson', "Introduction: {$ch['title']}", 15, null],
                    ['video', "Video lesson: {$ch['title']}", 10, $videoUrl],
                    ['lesson', "Key points: {$ch['title']}", 20, null],
                    ['assignment', "Practice: {$ch['title']}", 30, null],
                ];
                foreach ($lessons as $p => [$type, $title, $minutes, $url]) {
                    if ($type === 'video' && ! $url) {
                        continue;
                    }
                    $lessonIds[] = DB::table('content_lessons')->insertGetId([
                        'course_id' => $courseId, 'course_module_id' => $moduleId, 'module_number' => $n, 'module_title' => $chapterTitle,
                        'title' => $title, 'slug' => Str::slug("{$c['code']} {$title}").'-'.Str::lower(Str::random(4)),
                        'content_type' => $type, 'summary' => "{$ch['title']}: ".implode(', ', $ch['points']).'.',
                        'body' => "## {$title}\n\nIn this lesson of {$c['name']} you will learn:\n\n"
                            .implode("\n", array_map(fn ($pt, $k) => ($k + 1).". {$pt}", $ch['points'], array_keys($ch['points'])))
                            ."\n\nWatch the chapter video, then try the practice task. Ask your teacher in class if anything is unclear.",
                        'video_url' => $url, 'duration_minutes' => $minutes, 'position' => $p + 1,
                        'visibility' => 'visible', 'is_published' => 1, 'completion_required' => 0, 'allow_comments' => 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ], 'content_lesson_id');
                }
            }

            // Enrol a rotating group of students (plus the demo student in two courses).
            $group = [];
            foreach ($students as $si => $s) {
                if (($si + $ci) % 4 === 0 || ($s->email === 'student@example.com' && in_array($ci, [0, 7], true))) {
                    $group[] = $s;
                }
            }
            foreach ($group as $k => $s) {
                DB::table('enrollments')->insertOrIgnore([
                    'student_id' => $s->student_id, 'course_id' => $courseId,
                    'class_room_id' => $rooms ? $rooms[($courseId + $k) % count($rooms)] : null,
                    'academic_year_id' => $year, 'semester_id' => $semester, 'enrollment_date' => $now->subDays(30)->toDateString(),
                    'status' => 'studying', 'note' => 'Demo enrolment', 'created_at' => $now, 'updated_at' => $now,
                ]);
                foreach (array_slice($lessonIds, 0, ($k * 3 + $ci) % (count($lessonIds) + 1)) as $lessonId) {
                    DB::table('lesson_progress')->insertOrIgnore([
                        'user_id' => $s->user_id, 'course_id' => $courseId, 'content_lesson_id' => $lessonId, 'status' => 'completed',
                        'completed_at' => $now->subDays(mt_rand(1, 25)), 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            // Homework with submissions.
            $due = $now->addDays(2 + $ci % 6);
            $hwId = DB::table('homeworks')->insertGetId([
                'course_id' => $courseId, 'created_by' => $teacher->user_id,
                'title' => "Practice set: {$c['chapters'][0]['title']}", 'title_kh' => 'លំហាត់អនុវត្ត',
                'instructions' => "Answer three short questions about: ".implode(', ', $c['chapters'][0]['points']).'.',
                'due_at' => $due, 'max_points' => 20, 'is_published' => 1, 'created_at' => $now->subDays(6), 'updated_at' => $now,
            ]);
            foreach ($group as $k => $s) {
                if ($k % 3 === 2) {
                    continue;
                }
                $graded = $k % 3 === 0;
                DB::table('homework_submissions')->insertOrIgnore([
                    'homework_id' => $hwId, 'user_id' => $s->user_id,
                    'answer_text' => 'My answers: '.implode('; ', $c['chapters'][0]['points']).'.',
                    'status' => $graded ? 'graded' : 'submitted', 'grade' => $graded ? 12 + $k % 9 : null,
                    'feedback' => $graded ? 'Clear answers, well done.' : null,
                    'submitted_at' => $now->subDays($k % 4), 'graded_at' => $graded ? $now->subDay() : null,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            // Quiz: "Which topic is taught in chapter N?" built from the key points.
            $quizId = DB::table('quizzes')->insertGetId([
                'course_id' => $courseId, 'created_by' => $teacher->user_id, 'title' => "{$c['name']}: check your understanding",
                'title_kh' => 'តេស្តពិនិត្យការយល់ដឹង', 'description' => 'One question per chapter.',
                'time_limit_minutes' => 5, 'pass_percent' => 60, 'due_at' => $now->addDays(10), 'is_published' => 1,
                'created_at' => $now->subDays(3), 'updated_at' => $now,
            ]);
            $qids = [];
            foreach ($c['chapters'] as $m => $ch) {
                $others = [];
                foreach ($c['chapters'] as $o => $och) {
                    if ($o !== $m) {
                        $others[] = $och['points'][($m + $o) % 3];
                    }
                }
                $correct = $m % 3;
                $options = $others;
                array_splice($options, $correct, 0, [$ch['points'][0]]);
                $qids[] = DB::table('quiz_questions')->insertGetId([
                    'quiz_id' => $quizId, 'question' => "Which topic is taught in “{$ch['title']}”?",
                    'options' => json_encode(array_values($options)), 'correct_index' => $correct,
                    'explanation' => "Chapter ".($m + 1).' covers: '.implode(', ', $ch['points']).'.',
                    'points' => 1, 'position' => $m, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            foreach (array_slice($group, 0, 5) as $k => $s) {
                $right = 1 + $k % 3;
                $answers = array_map(fn ($qid, $i) => ['question_id' => $qid, 'selected_index' => $i < $right ? $i % 3 : ($i + 1) % 3], $qids, array_keys($qids));
                DB::table('quiz_attempts')->insert([
                    'quiz_id' => $quizId, 'user_id' => $s->user_id, 'score' => $right, 'total_points' => 3,
                    'percent' => (int) round($right / 3 * 100), 'passed' => $right >= 2, 'answers' => json_encode($answers),
                    'duration_seconds' => 90 + $k * 20, 'created_at' => $now->subDays($k), 'updated_at' => $now->subDays($k),
                ]);
            }

            // Attendance: 4 weeks, Tuesdays and Thursdays.
            $statuses = ['present', 'present', 'present', 'late', 'present', 'absent', 'present', 'excused'];
            for ($w = 0; $w < 4; $w++) {
                foreach ([1, 3] as $offset) {
                    $day = $now->startOfWeek()->subWeeks($w)->addDays($offset);
                    if ($day->isFuture()) {
                        continue;
                    }
                    DB::table('attendances')->insertOrIgnore(array_map(fn ($s, $k) => [
                        'course_id' => $courseId, 'student_id' => $s->student_id, 'attended_on' => $day->toDateString(),
                        'status' => $statuses[($k + $w + $offset + $ci) % count($statuses)], 'recorded_by' => $teacher->user_id,
                        'created_at' => $day, 'updated_at' => $day,
                    ], $group, array_keys($group)));
                }
            }
        }

        $this->command?->info(sprintf('More courses: %d courses with %d teaching videos.', count($spec), $videoCount));
    }

    /** Category id by name; creates the category if it does not exist yet. */
    public static function categoryId(string $name): int
    {
        $id = DB::table('course_categories')->where('category_name', $name)->value('course_category_id');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('course_categories')->insertGetId([
            'category_code' => 'CAT-'.str_pad((string) (DB::table('course_categories')->max('course_category_id') + 1), 3, '0', STR_PAD_LEFT),
            'category_name' => $name,
            'description' => $name === 'Business & Soft Skills' ? 'Communication, marketing, project management and entrepreneurship.' : null,
            'created_at' => now(), 'updated_at' => now(),
        ], 'course_category_id');
    }
}
