<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentPromotion;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Saved final results (GPA/credits), year-level promotion, and enrollment → term reconciliation. */
class AcademicRecordsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->teacher = User::where('email', 'teacher@example.com')->firstOrFail();
    }

    private function student(string $code, array $extra = []): Student
    {
        return Student::create($extra + ['student_code' => $code, 'first_name' => 'សុខ', 'email' => strtolower($code).'@example.test', 'status' => 'active']);
    }

    private function enroll(Student $s, Course $c, array $extra = []): Enrollment
    {
        return Enrollment::create($extra + ['student_id' => $s->student_id, 'course_id' => $c->course_id,
            'enrollment_date' => now()->subMonth()->toDateString(), 'status' => 'studying']);
    }

    // ---------- Final results ----------

    public function test_finalize_saves_score_letter_points_and_course_credits(): void
    {
        $course = Course::firstOrFail();
        $course->update(['credits' => 4]);
        $scored = $this->student('STU-R1');
        $unscored = $this->student('STU-R2');
        $e1 = $this->enroll($scored, $course);
        $e2 = $this->enroll($unscored, $course);
        Attendance::create(['course_id' => $course->course_id, 'student_id' => $scored->student_id, 'attended_on' => now()->toDateString(), 'status' => 'present']);

        $this->actingAs($this->admin)->post(route('scores.finalize', $course))->assertSessionHasNoErrors();

        $e1->refresh();
        $this->assertTrue($e1->isFinalized());
        $this->assertSame('completed', $e1->status);
        $this->assertEquals(100, $e1->final_score);
        $this->assertSame('A', $e1->final_letter);
        $this->assertEquals(4.0, $e1->grade_points);
        $this->assertEquals(4.0, $e1->credits);
        $this->assertFalse($e2->refresh()->isFinalized(), 'A student with no score must not get an invented grade.');
        $this->assertTrue(AuditLog::where('action', 'result.finalized')->exists());

        // The transcript uses the saved result.
        $this->get(route('students.transcript', $scored))->assertOk()->assertSee('4.00');

        // Finalizing again does not change anything that is already final.
        $at = $e1->result_finalized_at;
        $this->post(route('scores.finalize', $course));
        $this->assertEquals($at, $e1->refresh()->result_finalized_at);
    }

    public function test_reopen_needs_a_reason_and_is_audited(): void
    {
        $course = Course::firstOrFail();
        $s = $this->student('STU-R3');
        $e = $this->enroll($s, $course);
        Attendance::create(['course_id' => $course->course_id, 'student_id' => $s->student_id, 'attended_on' => now()->toDateString(), 'status' => 'present']);
        $this->actingAs($this->admin)->post(route('scores.finalize', $course));

        $this->post(route('scores.reopen', $e), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->assertTrue($e->refresh()->isFinalized());

        $this->post(route('scores.reopen', $e), ['reason' => 'Score correction approved'])->assertSessionHasNoErrors();
        $this->assertFalse($e->refresh()->isFinalized());
        $this->assertNull($e->final_letter);
        $this->assertTrue(AuditLog::where('action', 'result.reopened')->exists());
    }

    public function test_teacher_cannot_finalize_without_permission(): void
    {
        $course = Course::firstOrFail();
        $this->actingAs($this->teacher)->post(route('scores.finalize', $course))->assertForbidden();
    }

    public function test_course_without_own_credits_uses_default(): void
    {
        $course = Course::firstOrFail();
        $course->update(['credits' => null]);
        $this->assertEquals(3, $course->refresh()->effectiveCredits());
        $course->update(['credits' => 2.5]);
        $this->assertEquals(2.5, $course->refresh()->effectiveCredits());
    }

    public function test_student_portal_shows_own_saved_results_and_cgpa(): void
    {
        $course = Course::firstOrFail();
        $course->update(['credits' => 3]);
        $user = User::factory()->create();
        $s = $this->student('STU-R9', ['email' => $user->email, 'year_level' => 2]);
        $this->enroll($s, $course);
        Attendance::create(['course_id' => $course->course_id, 'student_id' => $s->student_id, 'attended_on' => now()->toDateString(), 'status' => 'present']);
        $this->actingAs($this->admin)->post(route('scores.finalize', $course));

        \Laravel\Sanctum\Sanctum::actingAs($user);
        $data = $this->getJson('/api/my/results')->assertOk()->json('data');
        $this->assertSame('STU-R9', $data['student']['code']);
        $this->assertSame(2, (int) $data['student']['year_level']);
        $this->assertEquals(4.0, $data['summary']['cgpa']);
        $this->assertEquals(3, $data['summary']['credits_earned']);
        $row = $data['terms'][0]['courses'][0];
        $this->assertTrue($row['finalized']);
        $this->assertSame('A', $row['letter']);

        // Someone without a student record gets an empty answer, not someone else's data.
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/my/results')->assertOk()->assertJsonPath('data', null);
    }

    // ---------- Promotion ----------

    public function test_promotion_moves_selected_students_and_keeps_history(): void
    {
        $year = AcademicYear::create(['year_name' => '2030-2031', 'start_date' => '2030-10-01', 'end_date' => '2031-07-31']);
        $a = $this->student('STU-P1', ['year_level' => 1]);
        $b = $this->student('STU-P2', ['year_level' => 1]);
        $none = $this->student('STU-P3');               // no level recorded -> skipped
        $archived = $this->student('STU-P4', ['year_level' => 1]);
        $archived->forceFill(['archived_at' => now()])->save();

        $this->actingAs($this->admin)->get(route('promotions.index', ['year_level' => 1]))->assertOk()->assertSee('STU-P1');

        $this->post(route('promotions.store'), [
            'student_ids' => [$a->student_id, $b->student_id, $none->student_id, $archived->student_id],
            'to_level' => 2, 'academic_year_id' => $year->academic_year_id, 'note' => 'End of year',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, (int) $a->refresh()->year_level);
        $this->assertSame(2, (int) $b->refresh()->year_level);
        $this->assertNull($none->refresh()->year_level);
        $this->assertSame(1, (int) $archived->refresh()->year_level);
        $this->assertSame(2, StudentPromotion::count());
        $this->assertSame(2, AuditLog::where('action', 'student.promoted')->count());

        // History shows on the student profile.
        $this->get(route('students.show', $a))->assertOk()->assertSee('Year-level history')->assertSee('End of year');
    }

    public function test_teacher_cannot_promote(): void
    {
        $s = $this->student('STU-P5', ['year_level' => 1]);
        $this->actingAs($this->teacher)->get(route('promotions.index'))->assertForbidden();
        $this->post(route('promotions.store'), ['student_ids' => [$s->student_id], 'to_level' => 2])->assertForbidden();
        $this->assertSame(1, (int) $s->refresh()->year_level);
    }

    // ---------- Enrollment terms ----------

    public function test_missing_terms_are_listed_not_guessed_and_assigned_by_admin(): void
    {
        $year = AcademicYear::create(['year_name' => '2030-2031', 'start_date' => '2030-10-01', 'end_date' => '2031-07-31']);
        $sem = Semester::create(['academic_year_id' => $year->academic_year_id, 'semester_name' => 'Semester 1', 'start_date' => '2030-10-01', 'end_date' => '2031-02-28']);
        $e = $this->enroll($this->student('STU-T1'), Course::firstOrFail(), ['enrollment_date' => '2030-11-05']);

        // Viewing the review page changes nothing; it only suggests.
        $this->actingAs($this->admin)->get(route('enrollments.terms'))->assertOk()->assertSee('STU-T1')->assertSee('<i class="fas fa-lightbulb"></i> 2030-2031 · Semester 1', false);
        $this->assertNull($e->refresh()->semester_id);

        $this->post(route('enrollments.terms.assign'), ['enrollment_ids' => [$e->enrollment_id], 'semester_id' => $sem->semester_id, 'note' => 'Paper register'])
            ->assertSessionHasNoErrors();
        $e->refresh();
        $this->assertSame($sem->semester_id, (int) $e->semester_id);
        $this->assertSame($year->academic_year_id, (int) $e->academic_year_id);
        $this->assertTrue(AuditLog::where('action', 'enrollment.term_assigned')->exists());

        $this->actingAs($this->teacher)->get(route('enrollments.terms'))->assertForbidden();
    }

    public function test_new_enrollment_is_linked_to_the_term_of_its_date(): void
    {
        $year = AcademicYear::create(['year_name' => '2030-2031', 'start_date' => '2030-10-01', 'end_date' => '2031-07-31']);
        $sem = Semester::create(['academic_year_id' => $year->academic_year_id, 'semester_name' => 'Semester 2', 'start_date' => '2031-03-01', 'end_date' => '2031-07-31']);
        $s = $this->student('STU-T2');
        $course = Course::firstOrFail();

        $this->actingAs($this->admin)->post(route('enrollments.store'), [
            'student_id' => $s->student_id, 'course_id' => $course->course_id, 'enrollment_date' => '2031-04-02', 'status' => 'studying',
        ])->assertSessionHasNoErrors();

        $e = Enrollment::where('student_id', $s->student_id)->firstOrFail();
        $this->assertSame($sem->semester_id, (int) $e->semester_id);
        $this->assertSame($year->academic_year_id, (int) $e->academic_year_id);
    }
}
