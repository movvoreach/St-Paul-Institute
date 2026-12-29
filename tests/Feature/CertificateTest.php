<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Stored certificates: issued once when earned, QR verification, revoke / reinstate. */
class CertificateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
    }

    /** A student whose enrolment in $course is marked completed. */
    private function graduate(Course $course, string $status = 'completed'): array
    {
        $user = User::factory()->create(['first_name_latin' => 'Dara', 'last_name_latin' => 'Sok']);
        $user->roles()->sync([Role::where('slug', 'student')->value('id')]);
        $student = Student::create(['student_code' => 'STU-C'.$user->id, 'first_name' => 'ដារ៉ា', 'email' => $user->email, 'status' => 'active']);
        $enrollment = Enrollment::create(['student_id' => $student->student_id, 'course_id' => $course->course_id,
            'enrollment_date' => now()->subMonth()->toDateString(), 'status' => $status]);

        return [$user, $student, $enrollment];
    }

    public function test_earned_certificate_is_stored_once_with_number_and_qr(): void
    {
        $course = Course::firstOrFail();
        [$user] = $this->graduate($course);

        Sanctum::actingAs($user);
        $first = $this->getJson('/api/certificates')->assertOk()->assertJsonCount(1, 'data')->json('data.0');
        $this->getJson('/api/certificates')->assertOk()->assertJsonCount(1, 'data');

        $this->assertSame(1, Certificate::count());
        $this->assertMatchesRegularExpression('/^SPI-\d{4}-\d{6}$/', $first['certificate_no']);
        $this->assertSame($course->course_name, $first['course_title']);
        $this->assertTrue(AuditLog::where('action', 'certificate.issued')->exists());

        $detail = $this->getJson('/api/certificates/'.$course->course_id)->assertOk()->json('data');
        $this->assertStringContainsString('<svg', $detail['qr_svg']);
    }

    public function test_visible_lesson_activity_and_immediate_certificate(): void
    {
        $course = Course::firstOrFail();
        [$user, $student] = $this->graduate($course, 'studying');
        Sanctum::actingAs($user);
        $course->lessons()->update(['visibility' => 'hidden']);
        foreach (['first', 'last'] as $slug) {
            $lessons[] = $course->lessons()->create(['title' => $slug, 'slug' => 'test-'.$slug, 'visibility' => 'visible']);
        }
        $this->travelTo(now()->setTime(10, 0));
        foreach ($lessons as $lesson) {
            $url = '/api/lessons/'.$lesson->getKey();
            $this->postJson($url.'/activity')->assertOk();
            $this->travel(15)->seconds();
            $this->postJson($url.'/activity')->assertOk()->assertJsonPath('data.study_seconds', 15);
            $this->putJson($url.'/journal',['bookmarked'=>true,'notes'=>'Private notes'])->assertOk();
            $this->getJson($url.'/journal')->assertJsonPath('notes','Private notes');
            $this->getJson('/api/courses/'.$course->getKey().'/study')->assertOk()
                ->assertJsonPath('days',1)->assertJsonPath('history.data.0.seconds',15)
                ->assertJsonFragment(['content_lesson_id'=>$lesson->getKey()]);
            $this->assertDatabaseCount('certificates', 0);
            $this->postJson($url.'/complete')->assertOk();
        }
        $this->assertDatabaseHas('certificates', ['student_id' => $student->getKey(), 'course_id' => $course->getKey()]);
        $this->postJson($url.'/complete')->assertOk();
        $this->assertDatabaseCount('certificates', 1);
    }

    public function test_not_completed_means_no_certificate(): void
    {
        [$user] = $this->graduate(Course::firstOrFail(), 'studying');
        Sanctum::actingAs($user);
        $this->getJson('/api/certificates')->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame(0, Certificate::count());
    }

    public function test_public_verification_and_revocation(): void
    {
        [, , $enrollment] = $this->graduate(Course::firstOrFail());
        $certificate = app(\App\Services\CertificateService::class)->issue($enrollment->load(['student', 'course']));

        // Anyone (no sign-in) can check it.
        $this->get('/verify/'.$certificate->verification_code)->assertOk()->assertSee('Valid certificate')->assertSee($certificate->student_name);
        $this->getJson('/api/certificates/verify/'.$certificate->verification_code)->assertOk()->assertJsonPath('valid', true);
        $this->get('/verify/NOPE-NOPE-NOPE')->assertOk()->assertSee('Not found');

        // Revoking needs a reason; the record stays.
        $this->actingAs($this->admin)->post(route('certificates.revoke', $certificate), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->post(route('certificates.revoke', $certificate), ['reason' => 'Issued by mistake'])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();
        $this->get('/verify/'.$certificate->verification_code)->assertOk()->assertSee('Revoked');
        $this->getJson('/api/certificates/verify/'.$certificate->verification_code)->assertJsonPath('valid', false);

        $this->actingAs($this->admin)->post(route('certificates.reinstate', $certificate))->assertSessionHasNoErrors();
        $this->assertTrue($certificate->fresh()->isValid());
        $this->assertSame(1, Certificate::count());
    }

    public function test_admin_pages_and_permissions(): void
    {
        [, , $enrollment] = $this->graduate(Course::firstOrFail());

        $this->actingAs($this->admin)->get(route('certificates.index'))->assertOk()->assertSee($enrollment->student->student_code);
        $this->actingAs($this->admin)->post(route('certificates.issue'), ['enrollment_id' => $enrollment->enrollment_id])->assertSessionHasNoErrors();
        $certificate = Certificate::firstOrFail();
        $this->assertSame($this->admin->id, $certificate->issued_by);
        $this->actingAs($this->admin)->get(route('certificates.show', $certificate))->assertOk()->assertSee($certificate->certificate_no)->assertSee('<svg', false);

        $teacher = User::where('email', 'teacher@example.com')->firstOrFail();
        $this->actingAs($teacher)->get(route('certificates.index'))->assertForbidden();
        $this->actingAs($teacher)->post(route('certificates.revoke', $certificate), ['reason' => 'nope nope'])->assertForbidden();
    }
}
