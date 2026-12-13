<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Instructors / teachers see only the students enrolled in the courses they teach. */
class TeacherStudentScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Student $mine;

    private Student $other;

    private \App\Models\Course $myCourse;

    private \App\Models\Course $otherCourse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        // A teacher who teaches some courses, with a student outside all of them.
        foreach (Teacher::all() as $teacher) {
            $user = User::where('email', $teacher->email)->first();
            $courses = DB::table('course_teacher')->where('teacher_id', $teacher->teacher_id)->pluck('course_id');
            if (! $user || ! $user->hasRole('instructor') || $courses->isEmpty()) {
                continue;
            }
            $courses = $courses->merge(DB::table('homeworks')->where('created_by', $user->id)->pluck('course_id'))
                ->merge(DB::table('quizzes')->where('created_by', $user->id)->pluck('course_id'));
            $enrolled = Enrollment::whereIn('course_id', $courses)->pluck('student_id');
            $mine = Student::whereIn('student_id', $enrolled)->first();
            $other = Student::whereNotIn('student_id', $enrolled)->first();
            $otherCourse = \App\Models\Course::whereNotIn('course_id', $courses)->first();
            if ($mine && $other && $otherCourse) {
                [$this->teacher, $this->mine, $this->other] = [$user, $mine, $other];
                $this->myCourse = \App\Models\Course::findOrFail($courses->first());
                $this->otherCourse = $otherCourse;

                return;
            }
        }
        $this->markTestSkipped('Seed has no teacher with students outside their courses.');
    }

    public function test_web_student_list_shows_only_the_teachers_students(): void
    {
        $this->actingAs($this->teacher)->get('/students')->assertOk()
            ->assertSee($this->mine->student_code)
            ->assertDontSee($this->other->student_code);
    }

    public function test_admin_still_sees_every_student(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail())->get('/students')->assertOk()
            ->assertSee($this->mine->student_code)
            ->assertSee($this->other->student_code);
    }

    public function test_course_list_shows_teacher_only_their_courses_and_no_student_roster(): void
    {
        $page = $this->actingAs($this->teacher)->get('/courses')->assertOk();
        $page->assertSee(route('courses.modules.index', $this->myCourse), false)
            ->assertDontSee(route('courses.modules.index', $this->otherCourse), false)
            ->assertDontSee('aria-label="Assign teacher"', false)
            // Teachers cannot change official enrollment (registrar does).
            ->assertDontSee('aria-label="Enroll student"', false);
    }

    public function test_course_card_links_to_the_filtered_student_list(): void
    {
        $course = $this->myCourse;
        $url = route('students.index', ['course_id' => $course->course_id]);
        $this->actingAs($this->teacher)->get('/courses')->assertOk()
            ->assertSee('href="'.$url.'"', false)
            ->assertDontSee(route('students.index', ['course_id' => $this->otherCourse->course_id]), false);

        $ids = Enrollment::where('course_id', $course->course_id)->distinct()->pluck('student_id');
        $this->get($url)->assertOk()->assertSee($course->course_name)
            ->assertViewHas('students', fn ($students) => $students->total() === $ids->count()
                && $students->getCollection()->every(fn ($student) => $ids->contains($student->student_id)));
    }

    public function test_teacher_cannot_open_or_change_another_teachers_course(): void
    {
        $this->actingAs($this->teacher);

        $this->get("/courses/{$this->myCourse->course_id}/modules")->assertOk();
        $this->get("/courses/{$this->otherCourse->course_id}/modules")->assertForbidden();
        $this->post("/courses/{$this->otherCourse->course_id}/modules", ['title' => 'x', 'module_number' => 9])->assertForbidden();
        $this->get("/courses/{$this->otherCourse->course_id}/edit")->assertForbidden();
        $this->put("/courses/{$this->otherCourse->course_id}", ['course_name' => 'hijack'])->assertForbidden();

        // Cannot add themselves to someone else's course.
        $teacherId = Teacher::where('email', $this->teacher->email)->value('teacher_id');
        $this->post('/courses/assign-teacher', ['course_id' => $this->otherCourse->course_id, 'teacher_id' => $teacherId])->assertForbidden();
        $this->assertFalse(DB::table('course_teacher')->where('course_id', $this->otherCourse->course_id)->where('teacher_id', $teacherId)->exists());

        // The lesson form lists only their own courses.
        $this->get('/lessons/create')->assertOk()
            ->assertSee($this->myCourse->course_code)
            ->assertDontSee('('.$this->otherCourse->course_code.')');
    }

    public function test_admin_still_manages_every_course(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail());
        $this->get('/courses')->assertOk()->assertSee('aria-label="Assign teacher"', false)
            ->assertSee(route('courses.modules.index', $this->otherCourse), false);
        $this->get("/courses/{$this->otherCourse->course_id}/modules")->assertOk();
        $this->get("/courses/{$this->otherCourse->course_id}/edit")->assertOk();
    }

    public function test_api_student_list_and_lookup_are_scoped_for_teachers(): void
    {
        Sanctum::actingAs($this->teacher);

        $ids = collect($this->getJson('/api/students')->assertOk()->json('data'))->pluck('student_id');
        $this->assertTrue($ids->contains($this->mine->student_id));
        $this->assertFalse($ids->contains($this->other->student_id));

        $this->getJson("/api/students/{$this->mine->student_id}")->assertOk();
        $this->getJson("/api/students/{$this->other->student_id}")->assertNotFound();
    }
}
