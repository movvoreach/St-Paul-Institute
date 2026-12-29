<?php

namespace Tests\Feature;

use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use App\Notifications\TemporaryPasswordNotification;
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

    public function test_forgot_password_emails_a_temporary_password_that_must_be_changed(): void
    {
        Notification::fake();
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $user->createToken('old-device');

        // Unknown emails get the same answer (no account discovery) and nothing is sent.
        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertOk();
        Notification::assertNothingSent();

        $this->postJson('/api/forgot-password', ['email' => strtoupper($user->email)])->assertOk();

        $temp = null;
        Notification::assertSentTo($user, TemporaryPasswordNotification::class, function ($n) use (&$temp) {
            $temp = $n->password;

            return (bool) preg_match('/^[A-Za-z2-9]{12}$/', $temp);
        });
        $this->assertFalse(Hash::check('password', $user->fresh()->password), 'old password no longer works');
        $this->assertSame(0, $user->tokens()->count(), 'old sessions are signed out');

        // A second request within the cooldown does not change the password again.
        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();
        Notification::assertSentToTimes($user, TemporaryPasswordNotification::class, 1);

        // Signing in with it works and tells the portal to ask for a new password.
        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => $temp])
            ->assertOk()->assertJsonPath('user.must_change_password', true)->json('token');
        $auth = ['Authorization' => 'Bearer '.$token];

        // The temporary password itself is refused as the new one; no current password is needed.
        $this->putJson('/api/me/password', ['password' => $temp, 'password_confirmation' => $temp], $auth)
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->putJson('/api/me/password', ['password' => 'my-own-pass-1', 'password_confirmation' => 'my-own-pass-1'], $auth)
            ->assertOk();

        $this->assertFalse((bool) $user->fresh()->must_change_password);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'my-own-pass-1'])
            ->assertOk()->assertJsonPath('user.must_change_password', false);
    }

    public function test_forgot_password_keeps_the_old_password_when_the_email_fails(): void
    {
        $user = User::where('email', 'student@example.com')->firstOrFail();
        Notification::shouldReceive('send')->andThrow(new \RuntimeException('SMTP down'));

        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertStatus(503);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertFalse((bool) $user->fresh()->must_change_password);
    }

    public function test_enrollments_include_progress_fields_for_the_portal(): void
    {
        $user = User::where('email', 'student@example.com')->firstOrFail();
        Sanctum::actingAs($user);

        $rows = $this->getJson('/api/enrollments')->assertOk()->json('data');
        $this->assertNotEmpty($rows);
        foreach ($rows as $row) {
            foreach (['total_lessons', 'completed_count', 'completed_minutes', 'next_lesson_id', 'next_lesson_title', 'last_activity_at', 'progress', 'thumbnail_url'] as $key) {
                $this->assertArrayHasKey($key, $row);
            }
            $this->assertLessThanOrEqual($row['total_lessons'], $row['completed_count']);
            if ($row['next_lesson_id']) {
                $next = ContentLesson::findOrFail($row['next_lesson_id']);
                $this->assertSame($row['id'], $next->course_id);
                $this->assertSame($next->title, $row['next_lesson_title']);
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

        $completedWork = [];
        foreach ($course->lessons()->where('visibility', 'visible')->get() as $lesson) {
            $url = "/api/lessons/{$lesson->content_lesson_id}/complete";
            $type = $lesson->content_type;
            if (in_array($type, ['quiz', 'assignment'], true)) {
                if (isset($completedWork[$type])) continue;
                $model = $type === 'quiz' ? \App\Models\Quiz::class : \App\Models\Homework::class;
                $model::create(['course_id' => $course->course_id, 'title' => 'Required work', 'is_published' => true]);
                $this->postJson($url)->assertUnprocessable();
                foreach ($model::where('course_id', $course->course_id)->where('is_published', true)->get() as $work) {
                    if ($type === 'quiz') {
                        $work->attempts()->create(['user_id' => $user->id, 'score' => 1, 'total_points' => 1,
                            'percent' => 100, 'answers' => [0], 'passed' => true]);
                    } else {
                        $work->submissions()->updateOrCreate(['user_id' => $user->id], ['submitted_at' => now(), 'status' => 'submitted']);
                    }
                }
                \App\Services\CourseWorkCompletion::record($course->course_id, $user->id, $type);
                $completedWork[$type] = true;
            } elseif ($type === 'video' && ($lesson->video_url || data_get($lesson->metadata, 'video.upload_path'))) {
                $this->postJson($url)->assertUnprocessable();
                $this->postJson($url, ['watched_percent' => 89])->assertUnprocessable();
                $this->postJson($url, ['watched_percent' => 90])->assertOk();
            } else {
                $this->postJson($url)->assertOk();
            }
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
