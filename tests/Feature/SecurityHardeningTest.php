<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Phase 1: the confirmed security problems from the inspection report stay fixed.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function role(User $user, string $slug): User
    {
        $user->roles()->sync([Role::where('slug', $slug)->value('id')]);

        return $user;
    }

    /** A teacher account with a Teacher record but no assigned course. */
    private function unassignedTeacher(): User
    {
        $user = $this->role(User::factory()->create(), 'instructor');
        Teacher::create(['teacher_code' => 'TCH-T999', 'first_name' => 'Test', 'email' => $user->email, 'status' => 'active']);

        return $user;
    }

    /** A student account enrolled in exactly one course. */
    private function enrolledStudent(Course $course): User
    {
        $user = $this->role(User::factory()->create(), 'student');
        $student = Student::create(['student_code' => 'STU-T'.$user->id, 'first_name' => 'Test', 'email' => $user->email, 'status' => 'active']);
        Enrollment::create(['student_id' => $student->student_id, 'course_id' => $course->course_id, 'enrollment_date' => now()->toDateString(), 'status' => 'studying']);

        return $user;
    }

    // 1. Teachers without assigned courses ------------------------------------------

    public function test_teacher_without_assigned_courses_sees_no_course_and_no_student(): void
    {
        $teacher = $this->unassignedTeacher();
        $course = Course::firstOrFail();

        $this->actingAs($teacher)->get('/courses')->assertOk()->assertDontSee($course->course_code);
        $this->actingAs($teacher)->get("/courses/{$course->course_id}/edit")->assertForbidden();
        $this->actingAs($teacher)->get('/students')->assertOk()->assertDontSee(Student::firstOrFail()->student_code);
        $this->actingAs($teacher)->get('/students/'.Student::firstOrFail()->student_id)->assertForbidden();

        Sanctum::actingAs($teacher);
        $this->getJson('/api/teacher/classes')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/courses/{$course->course_id}/curriculum")->assertForbidden();
    }

    public function test_assigned_teacher_still_sees_their_course(): void
    {
        $teacher = $this->unassignedTeacher();
        $course = Course::firstOrFail();
        DB::table('course_teacher')->insert(['course_id' => $course->course_id, 'teacher_id' => Teacher::where('email', $teacher->email)->value('teacher_id')]);

        $this->actingAs($teacher)->get("/courses/{$course->course_id}/edit")->assertOk();
    }

    // 2. Lesson API -----------------------------------------------------------------

    public function test_lesson_content_needs_sign_in_and_enrolment(): void
    {
        $lesson = ContentLesson::where('visibility', 'visible')->firstOrFail();
        $course = $lesson->course;
        $other = Course::where('course_id', '!=', $course->course_id)->firstOrFail();

        $this->getJson("/api/lessons/{$lesson->content_lesson_id}")->assertUnauthorized();

        Sanctum::actingAs($this->enrolledStudent($other));
        $this->getJson("/api/lessons/{$lesson->content_lesson_id}")->assertForbidden();

        Sanctum::actingAs($this->enrolledStudent($course));
        $this->getJson("/api/lessons/{$lesson->content_lesson_id}")->assertOk()->assertJsonPath('data.id', $lesson->content_lesson_id);

        Sanctum::actingAs($this->unassignedTeacher());
        $this->getJson("/api/lessons/{$lesson->content_lesson_id}")->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->getJson("/api/lessons/{$lesson->content_lesson_id}")->assertOk();
    }

    public function test_hidden_lessons_are_staff_only(): void
    {
        $lesson = ContentLesson::where('visibility', 'visible')->firstOrFail();
        $lesson->update(['visibility' => 'hidden']);

        Sanctum::actingAs($this->enrolledStudent($lesson->course));
        $this->getJson("/api/lessons/{$lesson->content_lesson_id}")->assertNotFound();
    }

    public function test_public_outline_has_no_lesson_content(): void
    {
        $course = Course::where('visibility', 'public')->whereHas('lessons', fn ($q) => $q->where('visibility', 'visible'))->firstOrFail();

        $this->getJson("/api/courses/{$course->course_id}/lessons")->assertUnauthorized();
        $viewer = User::factory()->create();
        $viewer->roles()->sync([Role::where('slug', 'student')->value('id')]);
        Sanctum::actingAs($viewer);
        $response = $this->getJson("/api/courses/{$course->course_id}/lessons")->assertOk();
        $first = $response->json('data.0');
        $this->assertNotEmpty($first['title']);
        $this->assertNull($first['body']);
        $this->assertNull($first['video_url']);
        $this->assertTrue($first['isLocked']);

        // A signed-in nonmember cannot see the private outline.
        $course->update(['visibility' => 'private']);
        $this->getJson("/api/courses/{$course->course_id}/lessons")->assertNotFound();
    }

    // 3. Admin course management --------------------------------------------------

    public function test_guests_cannot_open_admin_course_management(): void
    {
        $this->get('/courses')->assertRedirect('/login');
        $student = User::where('email', 'student@example.com')->firstOrFail();
        $this->actingAs($student)->get('/courses')->assertForbidden();
    }

    // 4. Registration ---------------------------------------------------------------

    public function test_registration_waits_for_approval_by_default(): void
    {
        $this->postJson('/api/register', ['name' => 'New Learner', 'email' => 'new.learner@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertStatus(202)->assertJsonPath('status', 'pending_approval')->assertJsonMissingPath('token');

        $this->postJson('/api/login', ['email' => 'new.learner@example.com', 'password' => 'secret123'])->assertForbidden();

        $user = User::where('email', 'new.learner@example.com')->firstOrFail();
        $this->actingAs($this->admin)->post("/users/{$user->id}/approve")->assertSessionHasNoErrors();
        $this->postJson('/api/login', ['email' => 'new.learner@example.com', 'password' => 'secret123'])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_registration_can_be_closed_or_opened(): void
    {
        Setting::put('registration.mode', 'closed');
        $this->postJson('/api/register', ['name' => 'X', 'email' => 'x1@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x1@example.com']);

        Setting::put('registration.mode', 'open');
        $this->postJson('/api/register', ['name' => 'X', 'email' => 'x2@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertCreated()->assertJsonStructure(['token']);
    }

    public function test_staff_cannot_turn_themselves_into_students(): void
    {
        $course = Course::where('visibility', 'public')->firstOrFail();
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/courses/{$course->course_id}/enroll")->assertForbidden();
        $this->assertDatabaseMissing('students', ['email' => 'admin@example.com']);
    }

    // 5. Archive instead of delete ------------------------------------------------

    public function test_archiving_a_student_keeps_history_and_closes_the_login(): void
    {
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $student = Student::where('email', $user->email)->firstOrFail();
        $enrollments = Enrollment::where('student_id', $student->student_id)->count();
        $this->assertGreaterThan(0, $enrollments);
        $token = $user->createToken('test')->plainTextToken;

        $this->actingAs($this->admin)->delete("/students/{$student->student_id}")->assertRedirect('/students');

        $this->assertNotNull($student->fresh()->archived_at);
        $this->assertSame($enrollments, Enrollment::where('student_id', $student->student_id)->count());
        $this->assertSame(User::ACCOUNT_ARCHIVED, $user->fresh()->account_status);
        $this->assertTrue(AuditLog::where('action', 'student.archived')->where('auditable_id', $student->student_id)->exists());

        // Cannot sign in, and the old token no longer works.
        auth()->forgetGuards();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertForbidden();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();

        // Left out of the student list, shown under the "archived" filter.
        $this->flushSession(); // drop the "archived STU-…" flash message
        $this->actingAs($this->admin)->get('/students')->assertDontSee($student->student_code);
        $this->actingAs($this->admin)->get('/students?status=archived')->assertSee($student->student_code);

        // Restore brings both back.
        $this->actingAs($this->admin)->post("/students/{$student->student_id}/restore")->assertRedirect();
        $this->assertNull($student->fresh()->archived_at);
        auth()->forgetGuards();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
    }

    public function test_only_authorised_staff_archive_students(): void
    {
        $student = Student::firstOrFail();
        $this->actingAs($this->role(User::factory()->create(), 'instructor'))
            ->delete("/students/{$student->student_id}")->assertForbidden();
        $this->assertNull($student->fresh()->archived_at);
    }

    public function test_deleting_a_user_archives_the_account_and_keeps_their_work(): void
    {
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $submissions = DB::table('homework_submissions')->where('user_id', $user->id)->count();

        $this->actingAs($this->admin)->delete("/users/{$user->id}")->assertRedirect('/users');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'account_status' => 'archived']);
        $this->assertSame($submissions, DB::table('homework_submissions')->where('user_id', $user->id)->count());

        Sanctum::actingAs($this->admin);
        $this->deleteJson("/api/users/{$this->admin->id}")->assertStatus(422);
    }

    public function test_archived_staff_session_is_closed(): void
    {
        $teacher = $this->unassignedTeacher();
        $teacher->archive();

        $this->actingAs($teacher->fresh())->get('/dashboard')->assertForbidden();
        $this->post('/login', ['email' => $teacher->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    // 6. Course deletion ----------------------------------------------------------

    public function test_course_with_history_cannot_be_deleted_but_can_be_archived(): void
    {
        $course = Course::whereHas('enrollments')->firstOrFail();

        $this->actingAs($this->admin)->from('/courses')->delete("/courses/{$course->course_id}")
            ->assertRedirect('/courses')->assertSessionHasErrors('course');
        $this->assertDatabaseHas('courses', ['course_id' => $course->course_id]);

        Sanctum::actingAs($this->admin);
        $this->deleteJson("/api/courses/{$course->course_id}")->assertStatus(409)->assertJsonStructure(['history']);

        $this->actingAs($this->admin)->post("/courses/{$course->course_id}/archive")->assertRedirect();
        $this->assertNotNull($course->fresh()->archived_at);

        // Archived courses leave the public catalogue and close for self-enrolment.
        auth()->forgetGuards();
        $ids = collect($this->getJson('/api/courses')->json('data'))->pluck('id');
        $this->assertNotContains($course->course_id, $ids);

        $this->actingAs($this->admin)->post("/courses/{$course->course_id}/restore")->assertRedirect();
        $this->assertNull($course->fresh()->archived_at);
    }
}
