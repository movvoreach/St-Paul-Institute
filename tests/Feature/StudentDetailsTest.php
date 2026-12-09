<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Students page → View Details: route, permissions, relationships and preserved history. */
class StudentDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    /** A teacher, a student in one of their courses (+ that course), and a student outside them. */
    private function teacherCase(): array
    {
        foreach (Teacher::all() as $t) {
            $user = User::where('email', $t->email)->first();
            $courses = DB::table('course_teacher')->where('teacher_id', $t->teacher_id)->pluck('course_id');
            if (! $user || ! $user->hasRole('instructor') || $courses->isEmpty()) {
                continue;
            }
            $courses = $courses->merge(DB::table('homeworks')->where('created_by', $user->id)->pluck('course_id'))
                ->merge(DB::table('quizzes')->where('created_by', $user->id)->pluck('course_id'));
            $mineEnrollment = Enrollment::whereIn('course_id', $courses)->first();
            $other = Student::whereNotIn('student_id', Enrollment::whereIn('course_id', $courses)->pluck('student_id'))->first();
            $otherCourse = Course::whereNotIn('course_id', $courses)->first();
            if ($mineEnrollment && $other && $otherCourse) {
                return [$user, $mineEnrollment->student, $other, $otherCourse];
            }
        }
        $this->markTestSkipped('Seed has no suitable teacher.');
    }

    public function test_every_row_on_the_students_page_links_to_its_details(): void
    {
        $page = $this->actingAs($this->admin())->get('/students')->assertOk();
        foreach (Student::orderByDesc('student_id')->take(25)->get() as $student) { // first page (25 per page)
            $page->assertSee(route('students.show', $student), false);
        }
    }

    public function test_admin_sees_full_details_with_all_tabs(): void
    {
        $student = Enrollment::firstOrFail()->student;
        $student->update(['phone' => '012345678']);

        $this->actingAs($this->admin())->get(route('students.show', $student))->assertOk()
            ->assertSee($student->student_code)
            ->assertSee('012345678')
            ->assertSee('Overview')->assertSee('Enrolled Courses')->assertSee('Academic History')
            ->assertSee('Enrollment History')->assertSee('Grades & Results', false)
            ->assertSee($student->enrollments()->first()->course->course_name)
            ->assertSee(route('students.edit', $student), false);
    }

    public function test_previous_years_stay_listed_and_viewing_changes_nothing(): void
    {
        [$y1, $y2] = AcademicYear::orderBy('start_date')->take(2)->get()->all();
        $semester = DB::table('semesters')->value('semester_id');
        $student = Student::firstOrFail();
        [$c1, $c2] = Course::take(2)->get()->all();
        Enrollment::where('student_id', $student->student_id)->delete();
        Enrollment::create(['student_id' => $student->student_id, 'course_id' => $c1->course_id, 'academic_year_id' => $y1->academic_year_id,
            'semester_id' => $semester, 'enrollment_date' => $y1->start_date, 'status' => 'completed', 'note' => 'Year 1 record']);
        Enrollment::create(['student_id' => $student->student_id, 'course_id' => $c2->course_id, 'academic_year_id' => $y2->academic_year_id,
            'enrollment_date' => $y2->start_date, 'status' => 'studying']);
        $before = Enrollment::where('student_id', $student->student_id)->orderBy('enrollment_id')->get()->toArray();

        $this->actingAs($this->admin())->get(route('students.show', $student))->assertOk()
            ->assertSeeInOrder([$y1->year_name, $c1->course_name, $y2->year_name, $c2->course_name]) // history, oldest first
            ->assertSee('Year 1 record');

        // Read-only: the stored records are exactly as before.
        $this->assertSame($before, Enrollment::where('student_id', $student->student_id)->orderBy('enrollment_id')->get()->toArray());
    }

    public function test_teacher_sees_only_their_students_and_only_their_courses(): void
    {
        [$teacher, $mine, $other, $otherCourse] = $this->teacherCase();

        // Give the teacher's student an enrollment in someone else's course: it must stay hidden.
        Enrollment::firstOrCreate(['student_id' => $mine->student_id, 'course_id' => $otherCourse->course_id],
            ['enrollment_date' => now(), 'status' => 'studying']);
        $mine->update(['phone' => '099888777']);

        $this->actingAs($teacher);
        $this->get(route('students.show', $mine))->assertOk()
            ->assertDontSee($otherCourse->course_code)
            ->assertDontSee('099888777')            // personal contact data is not for teachers
            ->assertDontSee(route('students.edit', $mine), false)
            ->assertSee('Showing only records from your own courses');

        $this->get(route('students.show', $other))->assertForbidden();
    }

    public function test_guests_students_and_unknown_ids_are_refused(): void
    {
        $student = Student::firstOrFail();
        $this->get(route('students.show', $student))->assertRedirect('/login');

        $this->actingAs(User::where('email', 'student@example.com')->firstOrFail())
            ->get(route('students.show', $student))->assertForbidden();

        $this->actingAs($this->admin())->get('/students/999999')->assertNotFound();
        $this->assertNotSame(200, $this->get('/students/abc')->status()); // non-numeric ids never reach the page
    }
}
