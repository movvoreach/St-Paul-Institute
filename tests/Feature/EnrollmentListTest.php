<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Enrollment list: server-side pagination and filters; history is never deleted. */
class EnrollmentListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function enroll(string $code, array $extra = []): Enrollment
    {
        $s = Student::create(['student_code' => $code, 'first_name' => 'Name'.$code, 'status' => 'active']);

        return Enrollment::create($extra + ['student_id' => $s->student_id, 'course_id' => Course::value('course_id'),
            'enrollment_date' => now()->toDateString(), 'status' => 'studying']);
    }

    public function test_list_is_paginated_and_filterable(): void
    {
        foreach (range(1, 30) as $i) {
            $this->enroll('STU-L'.str_pad($i, 2, '0', STR_PAD_LEFT));
        }
        $this->enroll('STU-DROP', ['status' => 'dropped']);

        $this->actingAs($this->admin);
        $page1 = $this->get(route('enrollments.index'))->assertOk()->viewData('enrollments');
        $this->assertSame(25, $page1->count());
        $this->assertGreaterThanOrEqual(31, $page1->total());

        $found = $this->get(route('enrollments.index', ['q' => 'STU-L07']))->assertOk()->viewData('enrollments');
        $this->assertSame(['STU-L07'], $found->map(fn ($e) => $e->student->student_code)->all());
        $dropped = $this->get(route('enrollments.index', ['status' => 'dropped']))->viewData('enrollments');
        $this->assertTrue($dropped->every(fn ($e) => $e->status === 'dropped'));
        $this->get(route('enrollments.index', ['term' => 'missing']))->assertOk()->assertSee('ត្រូវពិនិត្យ');
    }

    public function test_enrollment_with_history_cannot_be_deleted(): void
    {
        $withAttendance = $this->enroll('STU-H1');
        Attendance::create(['course_id' => $withAttendance->course_id, 'student_id' => $withAttendance->student_id, 'attended_on' => now()->toDateString(), 'status' => 'present']);
        $completed = $this->enroll('STU-H2', ['status' => 'completed']);
        $clean = $this->enroll('STU-H3');

        $this->actingAs($this->admin);
        $this->delete(route('enrollments.destroy', $withAttendance))->assertSessionHasErrors('enrollment');
        $this->delete(route('enrollments.destroy', $completed))->assertSessionHasErrors('enrollment');
        $this->assertNotNull(Enrollment::find($withAttendance->enrollment_id));
        $this->assertNotNull(Enrollment::find($completed->enrollment_id));

        // A mistaken enrollment with no history can still be removed (and is audited).
        $this->delete(route('enrollments.destroy', $clean))->assertSessionHasNoErrors();
        $this->assertNull(Enrollment::find($clean->enrollment_id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'enrollment.deleted']);

        // Status can be changed inline instead.
        $this->put(route('enrollments.update', $withAttendance), ['status' => 'dropped'])->assertSessionHasNoErrors();
        $this->assertSame('dropped', $withAttendance->refresh()->status);
    }
}
