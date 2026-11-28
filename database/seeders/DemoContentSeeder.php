<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Rich, connected demo data for testing every screen of the app:
 *  - 6 more teachers and 40 more students (all with logins, password "password")
 *  - 8 more courses with generated thumbnails, chapters, reading + video lessons
 *  - enrolments, lesson progress, homework (with submissions, grades and image
 *    attachments), quizzes with attempts, 8 weeks of attendance
 *  - events with generated cover photos and RSVPs
 *  - a media library of real local photos and MP4 videos
 *
 * Pictures are drawn with GD; videos come from database/seeders/media/videos
 * (generate them with: swift database/seeders/media/make_videos.swift).
 * Safe to run once; it skips itself if its data is already there.
 */
class DemoContentSeeder extends Seeder
{
    private const MARKER_COURSE = 'CRS-201';

    protected string $font;
    protected string $fontBold;
    protected array $palettes = [
        [[37, 99, 235], [124, 58, 237]], [[22, 163, 74], [13, 148, 136]], [[234, 88, 12], [219, 39, 119]],
        [[124, 58, 237], [236, 72, 153]], [[8, 145, 178], [37, 99, 235]], [[217, 119, 6], [220, 38, 38]],
        [[15, 118, 110], [101, 163, 13]], [[79, 70, 229], [14, 165, 233]],
    ];

    public function run(): void
    {
        if (app()->runningUnitTests()) {
            return; // keeps tests fast and avoids writing demo files into real storage
        }
        if (DB::table('courses')->where('course_code', self::MARKER_COURSE)->exists()) {
            $this->command?->info('Demo content already seeded, skipping.');

            return;
        }

        mt_srand(2026);
        $this->font = '/System/Library/Fonts/Supplemental/Arial.ttf';
        $this->fontBold = '/System/Library/Fonts/Supplemental/Arial Bold.ttf';
        $now = CarbonImmutable::now();

        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $teacherRole = Role::where('slug', 'instructor')->firstOrFail();
        $admin = User::where('email', 'admin@example.com')->first();
        $categories = DB::table('course_categories')->pluck('course_category_id')->all();
        $rooms = DB::table('class_rooms')->pluck('class_room_id')->all();
        $year = DB::table('academic_years')->where('is_active', 1)->value('academic_year_id') ?? DB::table('academic_years')->value('academic_year_id');
        $semester = DB::table('semesters')->where('is_active', 1)->value('semester_id') ?? DB::table('semesters')->value('semester_id');

        // -----------------------------------------------------------------
        // Media files (videos + thumbnails) copied to public storage
        // -----------------------------------------------------------------
        $videos = $this->copyVideos();

        // -----------------------------------------------------------------
        // Teachers
        // -----------------------------------------------------------------
        $teacherData = [
            ['ចាន់', 'ថុល', 'Chan', 'Thol', 'Male', 'Software Engineering'],
            ['សុខ', 'លីណា', 'Sok', 'Lina', 'Female', 'Data Science'],
            ['ហេង', 'វិចិត្រ', 'Heng', 'Vichet', 'Male', 'Networking & Security'],
            ['ម៉ម', 'ស្រីនាង', 'Mom', 'Sreyneang', 'Female', 'UI/UX Design'],
            ['គឹម', 'សុផល', 'Kim', 'Sophal', 'Male', 'Cloud Computing'],
            ['ពេជ្រ', 'ចាន់ធី', 'Pich', 'Chanthy', 'Female', 'Business IT'],
        ];
        $teachers = [];
        foreach ($teacherData as $i => [$kf, $kl, $lf, $ll, $gender, $spec]) {
            $email = strtolower("{$lf}.{$ll}").'@lms.edu.kh';
            $user = $this->user($kf, $kl, $lf, $ll, $email, $teacherRole->id);
            $teacherId = DB::table('teachers')->insertGetId([
                'teacher_code' => sprintf('TCH-%03d', 101 + $i),
                'first_name' => $kf, 'last_name' => $kl, 'first_name_latin' => $lf, 'last_name_latin' => $ll,
                'gender' => $gender, 'phone' => sprintf('012 %03d %03d', 300 + $i * 7, 100 + $i * 13), 'email' => $email,
                'specialization' => $spec, 'hire_date' => $now->subYears(1 + $i)->toDateString(), 'status' => 'active',
                'address' => 'Phnom Penh', 'created_at' => $now, 'updated_at' => $now,
            ], 'teacher_id');
            $teachers[] = ['id' => $teacherId, 'user_id' => $user->id];
        }

        // -----------------------------------------------------------------
        // Students
        // -----------------------------------------------------------------
        $kFirst = ['សុភា', 'វណ្ណា', 'ដារា', 'ចន្ទ្រា', 'រតនា', 'បូរ៉ា', 'សុខា', 'ពិសី', 'វិសាល', 'ស្រីលក្ខ', 'មករា', 'សុវណ្ណ', 'និមល', 'ធីតា', 'រស្មី', 'កុសល', 'ចាន់ណា', 'សុផាត', 'លីហួរ', 'សំណាង'];
        $lFirst = ['Sophea', 'Vanna', 'Dara', 'Chantrea', 'Ratana', 'Bora', 'Sokha', 'Pisey', 'Visal', 'Sreyleak', 'Makara', 'Sovann', 'Nimol', 'Thida', 'Raksmey', 'Kosal', 'Channa', 'Sophat', 'Lyhuor', 'Samnang'];
        $kLast = ['ហេង', 'សុខ', 'ចាន់', 'លឹម', 'ឈឹម', 'ម៉ៅ', 'នួន', 'កែវ'];
        $lLast = ['Heng', 'Sok', 'Chan', 'Lim', 'Chhim', 'Mao', 'Noun', 'Keo'];
        $students = [];
        $nextCode = (int) DB::table('students')->max('student_id') + 2001;
        for ($i = 0; $i < 40; $i++) {
            $f = $i % 20;
            $l = ($i * 3 + intdiv($i, 20)) % 8;
            $email = strtolower($lFirst[$f].'.'.$lLast[$l]).($i >= 20 ? '2' : '').'@student.edu.kh';
            $user = $this->user($kFirst[$f], $kLast[$l], $lFirst[$f], $lLast[$l], $email, $studentRole->id);
            $studentId = DB::table('students')->insertGetId([
                'student_code' => 'STU-'.($nextCode + $i),
                'first_name' => $kFirst[$f], 'last_name' => $kLast[$l], 'first_name_latin' => $lFirst[$f], 'last_name_latin' => $lLast[$l],
                'gender' => $f % 2 ? 'Female' : 'Male', 'date_of_birth' => $now->subYears(19 + $i % 5)->subDays($i * 11)->toDateString(),
                'phone' => sprintf('09%d %03d %03d', 2 + $i % 7, 100 + $i * 7 % 900, 200 + $i * 13 % 700), 'email' => $email,
                'address' => ['Phnom Penh', 'Siem Reap', 'Battambang', 'Kampong Cham', 'Kampot'][$i % 5], 'status' => 'active',
                'created_at' => $now, 'updated_at' => $now,
            ], 'student_id');
            $students[] = ['id' => $studentId, 'user_id' => $user->id];
        }

        // -----------------------------------------------------------------
        // Courses with thumbnails, chapters and lessons
        // -----------------------------------------------------------------
        $courseData = [
            ['Python Programming for Beginners', 'Variables, loops, functions and small projects in Python 3.', ['Getting started', 'Control flow', 'Functions & files'], 'lecture-web-dev'],
            ['UI/UX Design Fundamentals', 'User research, wireframes, Figma prototypes and usability testing.', ['Design thinking', 'Wireframing', 'Prototyping'], 'workshop-ai'],
            ['Computer Networks', 'OSI model, TCP/IP, routing, switching and network security basics.', ['Network basics', 'TCP/IP', 'Security'], 'lab-database'],
            ['Machine Learning Essentials', 'Regression, classification and model evaluation with scikit-learn.', ['Data preparation', 'Supervised learning', 'Evaluation'], 'workshop-ai'],
            ['Cloud Computing with AWS', 'EC2, S3, IAM and deploying web apps to the cloud.', ['Cloud concepts', 'Core services', 'Deployment'], 'lecture-flutter'],
            ['Digital Marketing', 'SEO, social media campaigns and analytics for small businesses.', ['Marketing basics', 'Social media', 'Analytics'], 'campus-tour'],
            ['Cybersecurity Basics', 'Threats, passwords, encryption and safe browsing habits.', ['Threats', 'Cryptography', 'Defence'], 'lab-database'],
            ['English for IT Professionals', 'Technical vocabulary, emails, presentations and interviews.', ['Vocabulary', 'Writing', 'Speaking'], 'graduation-2026'],
        ];
        $courses = [];
        $categoryMap = json_decode(file_get_contents(database_path('seeders/media/course_categories.json')), true);
        foreach ($courseData as $i => [$name, $desc, $chapters, $videoKey]) {
            $code = sprintf('CRS-%03d', 201 + $i);
            [$c1, $c2] = $this->palettes[$i % count($this->palettes)];
            $thumb = "courses/thumbnails/demo-{$code}.png";
            $this->drawImage($thumb, 1170, 600, $c1, $c2, '', '');

            $courseId = DB::table('courses')->insertGetId([
                'course_category_id' => MoreCoursesSeeder::categoryId($categoryMap[$code] ?? 'Web Development'),
                'course_code' => $code, 'course_name' => $name, 'course_type' => 'course', 'description' => $desc,
                'requirements' => 'A laptop and curiosity.', 'outcomes' => 'Finish a small real-world project.',
                'price' => 0, 'is_sequential' => $i % 2, 'in_app_purchase' => 0, 'access_days' => 365, 'drip_content' => 0,
                'meta_keywords' => Str::slug($name, ','), 'meta_description' => $desc,
                'thumbnail_url' => 'storage/'.$thumb,
                'visibility' => $i === 7 ? 'university_students' : 'public',
                'created_at' => $now->subDays(60 - $i), 'updated_at' => $now,
            ], 'course_id');
            $teacher = $teachers[$i % count($teachers)];
            DB::table('course_teacher')->insert(['course_id' => $courseId, 'teacher_id' => $teacher['id'], 'created_at' => $now, 'updated_at' => $now]);

            $lessonIds = [];
            foreach ($chapters as $m => $chapter) {
                $moduleId = DB::table('course_modules')->insertGetId([
                    'course_id' => $courseId, 'module_number' => $m + 1, 'title' => 'Chapter '.($m + 1).': '.$chapter,
                    'description' => "Everything about {$chapter}.", 'created_at' => $now, 'updated_at' => $now,
                ], 'course_module_id');
                for ($p = 0; $p < 3; $p++) {
                    $isVideo = $p === 1;
                    $title = $isVideo ? "{$chapter}: video lecture" : ($p === 0 ? "Introduction to {$chapter}" : "{$chapter}: practice exercises");
                    $lessonIds[] = DB::table('content_lessons')->insertGetId([
                        'course_id' => $courseId, 'course_module_id' => $moduleId, 'module_number' => $m + 1,
                        'module_title' => 'Chapter '.($m + 1).': '.$chapter, 'title' => $title,
                        'slug' => Str::slug("{$code} {$title}").'-'.Str::lower(Str::random(4)),
                        'content_type' => $isVideo ? 'video' : 'lesson',
                        'summary' => "In this lesson you will learn {$chapter} step by step.",
                        'body' => "## {$title}\n\nThis lesson covers the key ideas of {$chapter} in {$name}.\n\n"
                            ."1. Read the explanation carefully.\n2. Try the examples yourself.\n3. Write down one question for the next class.\n\n"
                            .'Tip: practise a little every day. Small steps add up!',
                        'video_url' => $isVideo ? $videos[$videoKey]['url'] : null,
                        'duration_minutes' => $isVideo ? 6 : 20 + $p * 10, 'position' => $p + 1,
                        'visibility' => 'visible', 'is_published' => 1, 'completion_required' => 0, 'allow_comments' => 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ], 'content_lesson_id');
                }
            }
            $courses[] = ['id' => $courseId, 'code' => $code, 'name' => $name, 'teacher_user' => $teacher['user_id'], 'lessons' => $lessonIds];
        }

        // Give existing courses that still use web images a local thumbnail too (works offline).
        foreach (DB::table('courses')->where(fn ($q) => $q->whereNull('thumbnail_url')->orWhere('thumbnail_url', 'like', 'http%'))->get() as $i => $c) {
            [$c1, $c2] = $this->palettes[($i + 3) % count($this->palettes)];
            $thumb = "courses/thumbnails/demo-{$c->course_code}.png";
            $this->drawImage($thumb, 1170, 600, $c1, $c2, '', '');
            DB::table('courses')->where('course_id', $c->course_id)->update(['thumbnail_url' => 'storage/'.$thumb]);
        }

        // -----------------------------------------------------------------
        // Enrolments + lesson progress
        // -----------------------------------------------------------------
        $enrolled = []; // course_id => [student rows]
        $demoStudentId = DB::table('students')->where('email', 'student@example.com')->value('student_id');
        foreach ($students as $si => $s) {
            $picks = array_unique([$si % 8, ($si * 3 + 1) % 8, ($si * 5 + 2) % 8]);
            foreach (array_slice($picks, 0, 2 + $si % 2) as $ci) {
                $this->enrol($s['id'], $courses[$ci]['id'], $rooms, $year, $semester, $si % 9 === 0 ? 'completed' : 'studying', $now);
                $enrolled[$courses[$ci]['id']][] = $s;
            }
        }
        if ($demoStudentId) { // the demo student account gets two of the new courses
            $demoUser = User::where('email', 'student@example.com')->value('id');
            foreach ([0, 4] as $ci) {
                $this->enrol($demoStudentId, $courses[$ci]['id'], $rooms, $year, $semester, 'studying', $now);
                $enrolled[$courses[$ci]['id']][] = ['id' => $demoStudentId, 'user_id' => $demoUser];
            }
        }
        foreach ($courses as $c) {
            foreach ($enrolled[$c['id']] ?? [] as $k => $s) {
                $done = ($k * 2 + 3) % (count($c['lessons']) + 1);
                foreach (array_slice($c['lessons'], 0, $done) as $lessonId) {
                    DB::table('lesson_progress')->insertOrIgnore([
                        'user_id' => $s['user_id'], 'course_id' => $c['id'], 'content_lesson_id' => $lessonId,
                        'status' => 'completed', 'completed_at' => $now->subDays(mt_rand(1, 30)), 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        }

        // -----------------------------------------------------------------
        // Homework with submissions (some with an image attachment) and grades
        // -----------------------------------------------------------------
        $hwTitles = [['Mini project proposal', 'សំណើគម្រោងតូច'], ['Chapter review questions', 'សំណួររំលឹកមេរៀន']];
        foreach ($courses as $ci => $c) {
            foreach ($hwTitles as $h => [$t, $tkh]) {
                $due = $h === 0 ? $now->addDays(3 + $ci) : $now->subDays(4 + $ci);
                $hwId = DB::table('homeworks')->insertGetId([
                    'course_id' => $c['id'], 'created_by' => $c['teacher_user'], 'title' => "{$t}: {$c['name']}", 'title_kh' => $tkh,
                    'instructions' => "Answer clearly and attach a screenshot or photo of your work.\n\nDue ".$due->toFormattedDateString().'.',
                    'due_at' => $due, 'max_points' => $h === 0 ? 100 : 50, 'is_published' => 1,
                    'created_at' => $due->subDays(10), 'updated_at' => $now,
                ]);
                foreach ($enrolled[$c['id']] ?? [] as $k => $s) {
                    if (($k + $h) % 4 === 3) {
                        continue; // some students have not handed in yet
                    }
                    $submittedAt = $h === 0 ? $now->subDays(mt_rand(0, 2)) : $due->addDays($k % 5 === 0 ? 1 : -1);
                    $graded = $h === 1 && $k % 3 !== 0;
                    $file = null;
                    if ($k % 2 === 0) {
                        $file = "homework/submissions/demo-{$hwId}-{$k}.png";
                        $this->drawImage($file, 900, 600, [241, 245, 249], [203, 213, 225], 'My work', "Homework #{$hwId}", disk: 'local', dark: true);
                    }
                    DB::table('homework_submissions')->insert([
                        'homework_id' => $hwId, 'user_id' => $s['user_id'],
                        'answer_text' => "Here is my answer for {$t}. I practised the examples and summarised the main points.",
                        'file_path' => $file, 'file_name' => $file ? 'my-work.png' : null,
                        'status' => $graded ? 'graded' : ($submittedAt->gt($due) ? 'late' : 'submitted'),
                        'grade' => $graded ? 30 + ($k * 7) % 21 : null,
                        'feedback' => $graded ? ['Great work!', 'Good, but add more detail.', 'Well organised answer.'][$k % 3] : null,
                        'submitted_at' => $submittedAt, 'graded_at' => $graded ? $submittedAt->addDay() : null,
                        'created_at' => $submittedAt, 'updated_at' => $submittedAt,
                    ]);
                }
            }
        }

        // -----------------------------------------------------------------
        // Quizzes with questions and attempts
        // -----------------------------------------------------------------
        foreach ($courses as $ci => $c) {
            $quizId = DB::table('quizzes')->insertGetId([
                'course_id' => $c['id'], 'created_by' => $c['teacher_user'], 'title' => "{$c['name']}: Chapter 1 quiz",
                'title_kh' => 'តេស្តជំពូកទី ១', 'description' => 'Five quick questions to check your understanding.',
                'time_limit_minutes' => 10, 'pass_percent' => 60, 'due_at' => $now->addDays(7 + $ci), 'is_published' => 1,
                'created_at' => $now->subDays(5), 'updated_at' => $now,
            ]);
            $questions = [];
            for ($q = 0; $q < 5; $q++) {
                $correct = ($q + $ci) % 4;
                $questions[] = DB::table('quiz_questions')->insertGetId([
                    'quiz_id' => $quizId, 'question' => 'Question '.($q + 1).": which statement about {$c['name']} is correct?",
                    'options' => json_encode(array_map(fn ($o) => $o === $correct ? 'The correct statement' : 'A common mistake #'.($o + 1), range(0, 3))),
                    'correct_index' => $correct, 'explanation' => 'Review chapter 1 if you missed this one.',
                    'points' => 1, 'position' => $q, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            foreach (array_slice($enrolled[$c['id']] ?? [], 0, 6) as $k => $s) {
                $right = 2 + $k % 4;
                $answers = array_map(fn ($qid, $n) => ['question_id' => $qid, 'selected_index' => $n < $right ? ($n + $ci) % 4 : (($n + $ci) % 4 + 1) % 4], $questions, array_keys($questions));
                DB::table('quiz_attempts')->insert([
                    'quiz_id' => $quizId, 'user_id' => $s['user_id'], 'score' => $right, 'total_points' => 5,
                    'percent' => $right * 20, 'passed' => $right * 20 >= 60, 'answers' => json_encode($answers),
                    'duration_seconds' => 120 + $k * 37, 'created_at' => $now->subDays($k), 'updated_at' => $now->subDays($k),
                ]);
            }
        }

        // -----------------------------------------------------------------
        // Attendance: 8 weeks, two class days a week, for every new course
        // -----------------------------------------------------------------
        $weights = ['present', 'present', 'present', 'present', 'present', 'present', 'late', 'absent', 'excused', 'present'];
        foreach ($courses as $ci => $c) {
            for ($w = 0; $w < 8; $w++) {
                foreach ([1, 3] as $weekday) {
                    $day = $now->startOfWeek()->subWeeks($w)->addDays($weekday - 1 + $ci % 2);
                    if ($day->isFuture()) {
                        continue;
                    }
                    $rows = [];
                    foreach ($enrolled[$c['id']] ?? [] as $k => $s) {
                        $rows[] = [
                            'course_id' => $c['id'], 'student_id' => $s['id'], 'attended_on' => $day->toDateString(),
                            'status' => $weights[($k + $w * 3 + $weekday + $ci) % count($weights)],
                            'recorded_by' => $c['teacher_user'], 'created_at' => $day, 'updated_at' => $day,
                        ];
                    }
                    DB::table('attendances')->insertOrIgnore($rows);
                }
            }
        }

        // -----------------------------------------------------------------
        // Events with generated covers and RSVPs
        // -----------------------------------------------------------------
        $eventData = [
            ['Python Hackathon 2026', 'ការប្រកួត Python Hackathon', 'Workshop', 9, 'Innovation Lab', 'Chan Thol'],
            ['Midterm Examinations', 'ការប្រឡងពាក់កណ្ដាលឆមាស', 'Exam', 14, 'Exam Hall A', 'Academic Office'],
            ['Final Project Deadline', 'ថ្ងៃផុតកំណត់គម្រោងចុងក្រោយ', 'Deadline', 21, 'Online submission', 'All teachers'],
            ['Khmer New Year Celebration', 'ពិធីបុណ្យចូលឆ្នាំខ្មែរ', 'Culture', 30, 'Main courtyard', 'Student Union'],
            ['Inter-faculty Football Cup', 'ពានរង្វាន់បាល់ទាត់អន្តរមហាវិទ្យាល័យ', 'Sports', 5, 'Sports field', 'Sports Club'],
            ['Career Talk: Working in Tech', 'កិច្ចពិភាក្សាអាជីពបច្ចេកវិទ្យា', 'Campus', -6, 'Auditorium', 'Industry guests'],
            ['UI/UX Design Workshop', 'សិក្ខាសាលារចនា UI/UX', 'Workshop', -12, 'Design Studio', 'Mom Sreyneang'],
            ['Graduation Ceremony 2026', 'ពិធីប្រគល់សញ្ញាបត្រ ២០២៦', 'Campus', -20, 'Grand Hall', 'Rector'],
        ];
        $eventIds = [];
        foreach ($eventData as $i => [$title, $titleKh, $category, $inDays, $location, $speaker]) {
            $start = $now->startOfDay()->addDays($inDays)->setTime(8 + $i % 6, 30);
            [$c1, $c2] = $this->palettes[($i + 1) % count($this->palettes)];
            $cover = "events/covers/demo-event-{$i}.png";
            $this->drawImage($cover, 1600, 900, $c1, $c2, '', '');
            $eventId = DB::table('events')->insertGetId([
                'event_code' => 'EVT-D'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT), 'title' => $title, 'title_kh' => $titleKh,
                'category' => $category, 'starts_at' => $start, 'ends_at' => $start->addHours(3), 'location' => $location,
                'speaker' => $speaker, 'description' => "Join us for {$title}! Everyone at Saint Paul Institute is welcome.",
                'agenda' => json_encode([['time' => $start->format('H:i'), 'title' => 'Welcome'], ['time' => $start->addHour()->format('H:i'), 'title' => 'Main session'], ['time' => $start->addHours(2)->format('H:i'), 'title' => 'Q&A and photos']]),
                'cover_path' => $cover, 'capacity' => [80, 300, null, 500, 200, 150, 40, 600][$i], 'base_attendees' => 5 + $i * 3,
                'is_featured' => in_array($i, [0, 3, 7], true), 'created_by' => $admin?->id,
                'created_at' => $now->subDays(30), 'updated_at' => $now,
            ]);
            $eventIds[$title] = $eventId;
            foreach (array_slice($students, $i * 3, 4 + $i) as $s) {
                DB::table('event_rsvps')->insertOrIgnore(['event_id' => $eventId, 'user_id' => $s['user_id'], 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // -----------------------------------------------------------------
        // Media library: local photos and videos
        // -----------------------------------------------------------------
        $photoSets = [
            ['campus_life', 'Campus', ['Library reading room', 'Student lounge', 'Morning assembly', 'Campus garden']],
            ['lab', 'Lab', ['Computer lab session', 'Network cabling practice', 'Robotics club']],
            ['workshop', 'Workshop', ['Hackathon teamwork', 'Design sprint', 'Guest speaker Q&A']],
            ['graduation', 'Graduation', ['Graduates on stage', 'Family photos', 'Caps in the air']],
            ['lecture', 'Lecture', ['Python class', 'Machine learning lecture', 'English presentation day']],
        ];
        $n = 0;
        foreach ($photoSets as [$cat, $label, $titles]) {
            foreach ($titles as $title) {
                [$c1, $c2] = $this->palettes[$n % count($this->palettes)];
                $file = "media/photos/demo-photo-{$n}.png";
                $thumb = "media/thumbnails/demo-photo-{$n}.png";
                $this->drawImage($file, 1600, 1066, $c1, $c2, '', '');
                $this->drawImage($thumb, 600, 400, $c1, $c2, '', '');
                DB::table('media_assets')->insert([
                    'title' => $title, 'title_kh' => null, 'type' => 'photo', 'file_url' => '', 'file_path' => $file,
                    'thumbnail_path' => $thumb, 'file_size_bytes' => Storage::disk('public')->size($file), 'mime_type' => 'image/png',
                    'category' => $cat, 'event_id' => $cat === 'graduation' ? ($eventIds['Graduation Ceremony 2026'] ?? null) : ($cat === 'workshop' ? ($eventIds['UI/UX Design Workshop'] ?? null) : null),
                    'description' => "{$title} at Saint Paul Institute.", 'author_name' => 'Media Team', 'uploaded_by' => $admin?->id,
                    'views_count' => 20 + $n * 17, 'likes_count' => 3 + $n * 4, 'is_featured' => $n % 5 === 0,
                    'created_at' => $now->subDays($n), 'updated_at' => $now,
                ]);
                $n++;
            }
        }
        foreach ($videos as $key => $v) {
            DB::table('media_assets')->where('id', $v['id'])->update([
                'course_id' => match ($key) {
                    'lecture-web-dev' => $courses[0]['id'], 'workshop-ai' => $courses[3]['id'], 'lab-database' => $courses[2]['id'],
                    'lecture-flutter' => $courses[4]['id'], default => null,
                },
                'event_id' => $key === 'graduation-2026' ? ($eventIds['Graduation Ceremony 2026'] ?? null) : null,
            ]);
        }

        $this->command?->info(sprintf('Demo content: %d teachers, %d students, %d courses, %d events, %d photos, %d videos.',
            count($teachers), count($students), count($courses), count($eventIds), $n, count($videos)));
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function user(string $kf, string $kl, string $lf, string $ll, string $email, int $roleId): User
    {
        $user = User::firstOrCreate(['email' => $email], [
            'name' => trim("{$kf} {$kl} ({$lf} {$ll})"),
            'first_name' => $kf, 'last_name' => $kl, 'first_name_latin' => $lf, 'last_name_latin' => $ll,
            'password' => Hash::make('password'),
        ]);
        $user->roles()->syncWithoutDetaching([$roleId]);

        return $user;
    }

    private function enrol(int $studentId, int $courseId, array $rooms, $year, $semester, string $status, CarbonImmutable $now): void
    {
        DB::table('enrollments')->insertOrIgnore([
            'student_id' => $studentId, 'course_id' => $courseId, 'class_room_id' => $rooms ? $rooms[$courseId % count($rooms)] : null,
            'academic_year_id' => $year, 'semester_id' => $semester, 'enrollment_date' => $now->subDays(45)->toDateString(),
            'status' => $status, 'note' => 'Demo enrolment', 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    /** Copies the generated MP4s + thumbnails to public storage and registers them as media. */
    private function copyVideos(): array
    {
        $dir = database_path('seeders/media');
        $titles = [
            'lecture-web-dev' => ['Web Development: Lecture 1', 'lecture'], 'lecture-flutter' => ['Flutter Mobile: Widgets & State', 'lecture'],
            'lab-database' => ['Database Lab: SQL Joins', 'lab'], 'workshop-ai' => ['AI Workshop: Machine Learning Basics', 'workshop'],
            'campus-tour' => ['Campus Tour', 'campus_life'], 'graduation-2026' => ['Graduation 2026 Highlights', 'graduation'],
        ];
        $out = [];
        $disk = Storage::disk('public');
        foreach ($titles as $key => [$title, $category]) {
            $src = "{$dir}/videos/{$key}.mp4";
            if (! is_file($src)) {
                $this->command?->warn("Missing {$src}; run: swift database/seeders/media/make_videos.swift");

                continue;
            }
            $disk->put("media/videos/demo-{$key}.mp4", file_get_contents($src));
            $thumb = null;
            if (is_file("{$dir}/thumbs/{$key}.png")) {
                $thumb = "media/thumbnails/demo-video-{$key}.png";
                $disk->put($thumb, file_get_contents("{$dir}/thumbs/{$key}.png"));
            }
            $id = DB::table('media_assets')->insertGetId([
                'title' => $title, 'type' => 'video', 'file_url' => '', 'file_path' => "media/videos/demo-{$key}.mp4",
                'thumbnail_path' => $thumb, 'duration_seconds' => 6, 'file_size_bytes' => filesize($src), 'mime_type' => 'video/mp4',
                'category' => $category, 'description' => "{$title}. A short demo video stored on the school server.",
                'author_name' => 'Media Team', 'views_count' => mt_rand(40, 400), 'likes_count' => mt_rand(5, 80),
                'is_featured' => in_array($key, ['lecture-web-dev', 'graduation-2026'], true),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            // Lessons link to the streaming endpoint (made absolute per request by the API).
            $out[$key] = ['id' => $id, 'url' => "/api/media/{$id}/file"];
        }

        return $out;
    }

    /** Draws a gradient picture with a title and saves it as PNG on the given disk. */
    protected function drawImage(string $path, int $w, int $h, array $from, array $to, string $title, string $subtitle, string $disk = 'public', bool $dark = false): void
    {
        $img = imagecreatetruecolor($w, $h);
        for ($x = 0; $x < $w; $x += 2) {
            $t = $x / $w;
            $c = imagecolorallocate($img, (int) ($from[0] + ($to[0] - $from[0]) * $t), (int) ($from[1] + ($to[1] - $from[1]) * $t), (int) ($from[2] + ($to[2] - $from[2]) * $t));
            imagefilledrectangle($img, $x, 0, $x + 1, $h, $c);
        }
        // Soft abstract shapes; positions vary per file so every picture looks different.
        $seed = crc32($path);
        $soft = imagecolorallocatealpha($img, 255, 255, 255, 100);
        $softer = imagecolorallocatealpha($img, 255, 255, 255, 112);
        imagefilledellipse($img, (int) ($w * (0.65 + ($seed % 30) / 100)), (int) ($h * 0.2), (int) ($h * 0.9), (int) ($h * 0.9), $soft);
        imagefilledellipse($img, (int) ($w * (0.05 + ($seed % 17) / 100)), (int) ($h * 0.95), (int) ($h * 0.6), (int) ($h * 0.6), $soft);
        imagefilledellipse($img, (int) ($w * 0.45), (int) ($h * (0.3 + ($seed % 40) / 100)), (int) ($h * 0.35), (int) ($h * 0.35), $softer);
        imagesetthickness($img, max(2, (int) ($w / 400)));
        for ($k = -$h; $k < $w; $k += (int) max(40, $w / 18)) { // faint diagonal pattern
            imageline($img, $k, $h, $k + $h, 0, $softer);
        }
        if ($title === '') {
            ob_start();
            imagepng($img, null, 6);
            Storage::disk($disk)->put($path, ob_get_clean());
            imagedestroy($img);

            return;
        }

        $ink = $dark ? imagecolorallocate($img, 30, 41, 59) : imagecolorallocate($img, 255, 255, 255);
        $titleSize = max(18, (int) ($w / 22));
        $subSize = max(11, (int) ($w / 55));
        if (is_file($this->fontBold)) {
            $lines = explode("\n", wordwrap($title, max(10, (int) ($w / ($titleSize * 0.62))), "\n", true));
            $y = (int) ($h * 0.42);
            foreach (array_slice($lines, 0, 2) as $line) {
                imagettftext($img, $titleSize, 0, (int) ($w * 0.07), $y, $ink, $this->fontBold, $line);
                $y += (int) ($titleSize * 1.35);
            }
            imagettftext($img, $subSize, 0, (int) ($w * 0.07), $y + (int) ($subSize * 0.6), $ink, $this->font, $subtitle);
        } else {
            imagestring($img, 5, 30, (int) ($h / 2), $title, $ink);
        }

        ob_start();
        imagepng($img, null, 6);
        Storage::disk($disk)->put($path, ob_get_clean());
        imagedestroy($img);
    }
}
