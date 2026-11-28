<?php

namespace Tests\Feature;

use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Endpoints used by the Vue web portal (frontent/). */
class WebPortalApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_forgot_and_reset_password_flow(): void
    {
        Notification::fake();
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $user->createToken('old-device');

        // Unknown emails get the same answer (no account discovery).
        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertOk();
        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user, &$token) {
            $token = $n->token;
            $url = $n->toMail($user)->actionUrl;

            return str_contains($url, '/reset-password?token=') && str_contains($url, urlencode($user->email));
        });

        $this->postJson('/api/reset-password', ['token' => 'wrong', 'email' => $user->email, 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertUnprocessable();
        $this->postJson('/api/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertOk();

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count(), 'old sessions are signed out');
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'new-password-1'])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_enrollments_include_progress_fields_for_the_portal(): void
    {
        $user = User::where('email', 'student@example.com')->firstOrFail();
        Sanctum::actingAs($user);

        $rows = $this->getJson('/api/enrollments')->assertOk()->json('data');
        $this->assertNotEmpty($rows);
        foreach ($rows as $row) {
            foreach (['total_lessons', 'completed_count', 'completed_minutes', 'next_lesson_id', 'progress', 'thumbnail_url'] as $key) {
                $this->assertArrayHasKey($key, $row);
            }
            $this->assertLessThanOrEqual($row['total_lessons'], $row['completed_count']);
            if ($row['next_lesson_id']) {
                $this->assertSame($row['id'], ContentLesson::findOrFail($row['next_lesson_id'])->course_id);
            }
        }
    }

    public function test_certificate_appears_only_after_every_lesson_is_completed(): void
    {
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $student = Student::where('email', $user->email)->firstOrFail();
        Sanctum::actingAs($user);

        // A course this student has not started.
        $course = Course::whereHas('lessons', fn ($q) => $q->where('visibility', 'visible'))
            ->whereNotIn('course_id', Enrollment::where('student_id', $student->student_id)->pluck('course_id'))
            ->firstOrFail();
        $this->postJson("/api/courses/{$course->course_id}/enroll")->assertCreated();

        $ids = $this->getJson('/api/certificates')->assertOk()->json('data.*.id');
        $this->assertNotContains($course->course_id, $ids);
        $this->getJson("/api/certificates/{$course->course_id}")->assertNotFound();

        foreach ($course->lessons()->where('visibility', 'visible')->pluck('content_lesson_id') as $lessonId) {
            $this->postJson("/api/lessons/{$lessonId}/complete")->assertOk();
        }
        $this->assertSame(
            $course->lessons()->where('visibility', 'visible')->count(),
            LessonProgress::where('user_id', $user->id)->where('course_id', $course->course_id)->where('status', 'completed')->count()
        );

        $this->getJson("/api/certificates/{$course->course_id}")->assertOk()
            ->assertJsonPath('data.course_title', $course->course_name)
            ->assertJsonPath('data.completed_lessons', fn ($n) => $n > 0)
            ->assertJsonStructure(['data' => ['credential_id', 'student_name', 'issue_date', 'total_lessons']]);
    }

    public function test_certificates_need_sign_in(): void
    {
        $this->getJson('/api/certificates')->assertUnauthorized();
    }
}
