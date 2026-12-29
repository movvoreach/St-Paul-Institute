<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Guards the API's access rules and the real (non-mock) teaching endpoints.
 * Runs against an in-memory database seeded with the demo data.
 */
class ApiSecurityAndTeachingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $role): User
    {
        $user = User::where('email', "{$role}@example.com")->firstOrFail();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_teacher_endpoints_require_a_signed_in_staff_member(): void
    {
        foreach (['classes', 'attendance', 'assignments', 'statistics'] as $path) {
            $this->getJson("/api/teacher/{$path}")->assertUnauthorized();
        }
        $this->postJson('/api/teacher/attendance', [])->assertUnauthorized();
        $this->postJson('/api/teacher/grade', [])->assertUnauthorized();

        $this->as('student');
        $this->getJson('/api/teacher/classes')->assertForbidden();
        $this->postJson('/api/teacher/grade', [])->assertForbidden();
    }

    public function test_students_cannot_manage_people_or_school_structure(): void
    {
        $this->as('student');
        foreach (['users', 'students', 'teachers', 'faculties', 'departments', 'academic-years'] as $resource) {
            $this->postJson("/api/{$resource}", [])->assertForbidden();
        }
        $this->getJson('/api/users')->assertForbidden();
        $this->getJson('/api/students')->assertForbidden();
        $this->postJson('/api/media', [])->assertForbidden();
    }

    public function test_guests_cannot_upload_or_delete_media(): void
    {
        $this->postJson('/api/media', [])->assertUnauthorized();
        $this->deleteJson('/api/media/1')->assertUnauthorized();
        $this->getJson('/api/media')->assertOk();
    }

    public function test_admin_keeps_full_access(): void
    {
        $this->as('admin');
        $this->getJson('/api/users')->assertOk();
        $this->postJson('/api/users', [])->assertUnprocessable();
        $this->getJson('/api/teacher/classes')->assertOk();
    }

    public function test_teacher_can_take_and_reload_attendance_for_a_real_class(): void
    {
        $this->as('teacher');
        $class = collect($this->getJson('/api/teacher/classes')->assertOk()->json('data'))
            ->firstWhere(fn ($c) => $c['students_count'] > 0);
        $this->assertNotNull($class, 'Seed data should have a class with students.');

        $roster = $this->getJson("/api/teacher/attendance?course_id={$class['id']}")->assertOk();
        $students = collect($roster->json('data'));
        $this->assertSame($class['students_count'], $students->count());
        $this->assertTrue($students->every(fn ($s) => $s['status'] === 'unrecorded'));

        $records = $students->map(fn ($s, $i) => ['student_id' => $s['student_id'], 'status' => $i === 0 ? 'absent' : 'present'])->all();
        $this->postJson('/api/teacher/attendance', ['course_id' => $class['id'], 'records' => $records])
            ->assertOk()
            ->assertJsonPath('counts.absent', 1)
            ->assertJsonPath('counts.present', count($records) - 1);

        $this->assertSame(count($records), Attendance::where('course_id', $class['id'])->count());
        $this->getJson("/api/teacher/attendance?class_code={$class['class_code']}")
            ->assertOk()->assertJsonPath('is_saved', true)->assertJsonPath('counts.absent', 1);

        // Saving again overwrites rather than duplicating.
        $this->postJson('/api/teacher/attendance', ['course_id' => $class['id'], 'records' => $records])->assertOk();
        $this->assertSame(count($records), Attendance::where('course_id', $class['id'])->count());

        $this->getJson('/api/teacher/classes')->assertOk()
            ->assertJsonFragment(['id' => $class['id'], 'attendance_taken' => true]);
        $this->assertGreaterThan(0, $this->getJson('/api/teacher/statistics')->assertOk()->json('data.overall_presence'));
    }

    public function test_attendance_rejects_students_outside_the_class_and_future_dates(): void
    {
        $this->as('teacher');
        $classId = collect($this->getJson('/api/teacher/classes')->json('data'))
            ->firstWhere(fn ($c) => $c['students_count'] > 0)['id'];
        $course = Course::findOrFail($classId);

        $this->postJson('/api/teacher/attendance', [
            'course_id' => $course->course_id,
            'records' => [['student_id' => 999999, 'status' => 'present']],
        ])->assertUnprocessable();

        $this->postJson('/api/teacher/attendance', [
            'course_id' => $course->course_id,
            'date' => now()->addDay()->toDateString(),
            'records' => [['student_id' => 1, 'status' => 'present']],
        ])->assertUnprocessable()->assertJsonValidationErrors('date');

        $this->getJson('/api/teacher/attendance?class_code=NOPE')->assertNotFound();
    }

    public function test_teacher_cannot_take_attendance_for_another_teachers_class(): void
    {
        $user = $this->as('teacher');
        $mine = collect($this->getJson('/api/teacher/classes')->json('data'))->pluck('id');
        $other = Course::whereNotIn('course_id', $mine)->first();
        if (! $other) {
            $this->markTestSkipped('Demo teacher manages every course in this seed.');
        }
        $this->getJson("/api/teacher/attendance?course_id={$other->course_id}")->assertForbidden();
    }

    public function test_reading_enrollments_never_creates_a_student_record(): void
    {
        $this->as('teacher');
        $before = Student::count();
        $this->getJson('/api/enrollments')->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame($before, Student::count());
    }

    public function test_private_courses_are_hidden_from_the_public_catalogue_and_cannot_be_self_enrolled(): void
    {
        $course = Course::firstOrFail();
        $course->update(['visibility' => 'private']);

        $this->getJson('/api/courses')->assertUnauthorized();
        $viewer = User::factory()->create();
        $viewer->roles()->sync([\App\Models\Role::where('slug', 'student')->value('id')]);
        Sanctum::actingAs($viewer);
        $ids = collect($this->getJson('/api/courses')->assertOk()->json('data'))->pluck('id');
        $this->assertNotContains($course->course_id, $ids);
        $this->getJson("/api/courses/{$course->course_id}")->assertNotFound();
        $this->postJson("/api/courses/{$course->course_id}/enroll")->assertNotFound();

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson("/api/courses/{$course->course_id}/enroll")->assertForbidden();
    }

    public function test_self_enrolment_creates_a_unique_student_code(): void
    {
        $course = Course::where('visibility', '!=', 'private')->firstOrFail();
        // A self-registered portal account: student role, no student record yet.
        $user = User::factory()->create();
        $user->roles()->sync([\App\Models\Role::where('slug', 'student')->value('id')]);
        Sanctum::actingAs($user);

        $this->postJson("/api/courses/{$course->course_id}/enroll")->assertCreated();
        $student = Student::where('email', $user->email)->firstOrFail();
        $this->assertSame(1, Student::where('student_code', $student->student_code)->count());
        $this->assertTrue(Enrollment::where('student_id', $student->student_id)->where('course_id', $course->course_id)->exists());
    }

    public function test_login_reports_the_highest_privilege_role(): void
    {
        $this->postJson('/api/login', ['email' => 'admin@example.com', 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.role', 'super-admin');
        $this->postJson('/api/login', ['email' => 'student@example.com', 'password' => 'wrong'])
            ->assertUnprocessable();
    }
}
