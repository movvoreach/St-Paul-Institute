<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Course approval workflow: draft → pending → approved | rejected. */
class CourseApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->teacher = User::factory()->create();
        $this->teacher->roles()->sync([Role::where('slug', 'instructor')->value('id')]);
        Teacher::create(['teacher_code' => 'TCH-AP1', 'first_name' => 'Ana', 'email' => $this->teacher->email, 'status' => 'active']);
    }

    private function teacherCreatesCourse(): Course
    {
        $this->actingAs($this->teacher)->post(route('courses.store'), [
            'course_category_id' => CourseCategory::value('course_category_id'),
            'course_name' => 'Data Structures 101',
            'description' => 'Lists, stacks and queues.',
        ])->assertSessionHasNoErrors();

        return Course::where('course_name', 'Data Structures 101')->firstOrFail();
    }

    public function test_existing_courses_stay_approved_and_teacher_course_starts_as_hidden_draft(): void
    {
        $this->assertSame(0, Course::where('approval_status', '!=', 'approved')->count());

        $course = $this->teacherCreatesCourse();
        $this->assertSame('draft', $course->approval_status);

        // Not visible to guests or students, but the teacher can open it.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/courses/'.$course->course_id)->assertUnauthorized();
        $student = User::where('email', 'student@example.com')->firstOrFail();
        Sanctum::actingAs($student);
        $this->getJson('/api/courses/'.$course->course_id)->assertNotFound();
        $this->postJson('/api/courses/'.$course->course_id.'/enroll')->assertStatus(404);
        $this->actingAs($this->teacher)->get(route('courses.edit', $course))->assertOk();
    }

    public function test_submit_approve_flow_notifies_and_audits(): void
    {
        $course = $this->teacherCreatesCourse();

        $this->actingAs($this->teacher)->post(route('courses.submit', $course))->assertSessionHasNoErrors();
        $this->assertSame('pending', $course->fresh()->approval_status);
        $this->assertTrue($this->admin->notifications()->where('data', 'like', '%course.submitted%')->exists());

        // The teacher cannot approve their own course.
        $this->actingAs($this->teacher)->post(route('courses.approve', $course))->assertForbidden();

        $this->actingAs($this->admin)->get(route('courses.index', ['approval' => 'pending']))->assertOk()->assertSee('Data Structures 101');
        $this->actingAs($this->admin)->post(route('courses.approve', $course), ['visibility' => 'university_students'])->assertSessionHasNoErrors();

        $course->refresh();
        $this->assertSame('approved', $course->approval_status);
        $this->assertSame('university_students', $course->visibility);
        $this->assertSame($this->admin->id, $course->reviewed_by);
        $this->assertTrue($this->teacher->notifications()->where('data', 'like', '%course.approved%')->exists());
        $this->assertSame(2, AuditLog::whereIn('action', ['course.submitted', 'course.approved'])->count());

        $student = User::where('email', 'student@example.com')->firstOrFail();
        Sanctum::actingAs($student);
        $this->getJson('/api/courses/'.$course->course_id)->assertOk();
    }

    public function test_reject_needs_a_reason_and_teacher_can_resubmit(): void
    {
        $course = $this->teacherCreatesCourse();
        $this->actingAs($this->teacher)->post(route('courses.submit', $course));

        $this->actingAs($this->admin)->post(route('courses.reject', $course), ['review_note' => ''])->assertSessionHasErrors('review_note');
        $this->actingAs($this->admin)->post(route('courses.reject', $course), ['review_note' => 'Please add learning outcomes.'])->assertSessionHasNoErrors();

        $course->refresh();
        $this->assertSame('rejected', $course->approval_status);
        $this->assertSame('Please add learning outcomes.', $course->review_note);
        $this->assertTrue($this->teacher->notifications()->where('data', 'like', '%course.rejected%')->exists());

        $this->actingAs($this->teacher)->post(route('courses.submit', $course))->assertSessionHasNoErrors();
        $this->assertSame('pending', $course->fresh()->approval_status);
    }

    public function test_students_cannot_be_enrolled_in_an_unapproved_course_and_live_courses_cannot_be_rejected(): void
    {
        $course = $this->teacherCreatesCourse();
        $student = Student::firstOrFail();

        $this->actingAs($this->admin)->post(route('enrollments.store'), [
            'student_id' => $student->student_id, 'course_id' => $course->course_id,
            'enrollment_date' => now()->toDateString(), 'status' => 'studying',
        ])->assertSessionHasErrors('course_id');
        $this->assertFalse(Enrollment::where('course_id', $course->course_id)->exists());

        // A live course with students is archived, never rejected (that would cut students off).
        $live = Enrollment::firstOrFail()->course;
        $this->actingAs($this->admin)->post(route('courses.reject', $live), ['review_note' => 'Not good enough'])->assertSessionHasErrors('course');
        $this->assertSame('approved', $live->fresh()->approval_status);
    }

    public function test_admin_created_course_is_approved_immediately(): void
    {
        $this->actingAs($this->admin)->post(route('courses.store'), [
            'course_category_id' => CourseCategory::value('course_category_id'),
            'course_name' => 'Admin Course',
        ])->assertSessionHasNoErrors();

        $course = Course::where('course_name', 'Admin Course')->firstOrFail();
        $this->assertSame('approved', $course->approval_status);
        $this->assertSame('public', $course->visibility);
    }

    public function test_admin_can_publish_an_approved_private_course_from_the_course_list(): void
    {
        $course = Course::create([
            'course_category_id' => CourseCategory::value('course_category_id'),
            'course_code' => 'PRIVATE-8',
            'course_name' => 'Private Course 8',
            'visibility' => 'private',
            'approval_status' => 'approved',
        ]);

        $this->actingAs($this->admin)->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Private')
            ->assertSee('Approve course');

        $this->actingAs($this->admin)->post(route('courses.approve', $course), ['visibility' => 'public'])
            ->assertSessionHasNoErrors();

        $this->assertSame('public', $course->fresh()->visibility);
        $this->assertSame('approved', $course->fresh()->approval_status);
    }
}
