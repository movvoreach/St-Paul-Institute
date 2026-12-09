<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\DiscussionPost;
use App\Models\DiscussionReport;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\Homework;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Discussion forum, academic calendar, notifications, settings and audit log. */
class ForumCalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Course $courseA;

    private Course $courseB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        [$this->courseA, $this->courseB] = Course::orderBy('course_id')->take(2)->get()->all();
    }

    private function role(User $user, string $slug): User
    {
        $user->roles()->sync([Role::where('slug', $slug)->value('id')]);

        return $user;
    }

    private function student(Course $course): User
    {
        $user = $this->role(User::factory()->create(), 'student');
        $student = Student::create(['student_code' => 'STU-F'.$user->id, 'first_name' => 'Test', 'email' => $user->email, 'status' => 'active']);
        Enrollment::create(['student_id' => $student->student_id, 'course_id' => $course->course_id, 'enrollment_date' => now()->toDateString(), 'status' => 'studying']);

        return $user;
    }

    private function teacher(Course $course): User
    {
        $user = $this->role(User::factory()->create(), 'instructor');
        $teacher = Teacher::create(['teacher_code' => 'TCH-F'.$user->id, 'first_name' => 'Teach', 'email' => $user->email, 'status' => 'active']);
        $teacher->courses()->attach($course->course_id);

        return $user;
    }

    private function ask(User $user, Course $course, string $type = 'question'): DiscussionPost
    {
        Sanctum::actingAs($user);
        $id = $this->postJson('/api/discussions', [
            'course_id' => $course->course_id, 'type' => $type,
            'title' => 'How does recursion work?', 'body' => 'I do not understand the base case in recursion.',
        ])->assertCreated()->json('data.id');

        return DiscussionPost::findOrFail($id);
    }

    // Forum -----------------------------------------------------------------------

    public function test_enrolled_student_asks_question_and_course_teacher_is_notified(): void
    {
        $student = $this->student($this->courseA);
        $teacher = $this->teacher($this->courseA);
        $other = $this->teacher($this->courseB);

        $post = $this->ask($student, $this->courseA);

        $this->assertSame(1, $teacher->notifications()->count());
        $this->assertSame(0, $other->notifications()->count());
        $this->assertTrue($post->isQuestion());
    }

    public function test_student_cannot_post_or_read_in_a_course_they_are_not_enrolled_in(): void
    {
        $student = $this->student($this->courseA);
        $outsider = $this->student($this->courseB);
        $post = $this->ask($student, $this->courseA);

        Sanctum::actingAs($outsider);
        $this->postJson('/api/discussions', [
            'course_id' => $this->courseA->course_id, 'type' => 'question',
            'title' => 'Sneaky question', 'body' => 'Posting where I am not enrolled.',
        ])->assertForbidden();
        $this->getJson('/api/discussions/'.$post->discussion_post_id)->assertForbidden();
        $this->getJson('/api/discussions?course_id='.$this->courseA->course_id)->assertForbidden();
        $this->getJson('/api/discussions')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_reply_notifies_author_and_author_can_accept_best_answer(): void
    {
        $student = $this->student($this->courseA);
        $teacher = $this->teacher($this->courseA);
        $post = $this->ask($student, $this->courseA);

        Sanctum::actingAs($teacher);
        $commentId = $this->postJson("/api/discussions/{$post->discussion_post_id}/comments", ['body' => 'Start from the base case.'])
            ->assertCreated()->json('comment_id');
        $this->assertSame(1, $student->notifications()->count());

        Sanctum::actingAs($student);
        $this->postJson("/api/discussions/{$post->discussion_post_id}/resolve", ['accepted_comment_id' => $commentId])
            ->assertOk()->assertJsonPath('data.is_resolved', true);
        $this->assertSame($commentId, $post->fresh()->accepted_comment_id);
    }

    public function test_teacher_moderates_only_their_own_courses(): void
    {
        $student = $this->student($this->courseA);
        $post = $this->ask($student, $this->courseA);
        $teacherA = $this->teacher($this->courseA);
        $teacherB = $this->teacher($this->courseB);

        Sanctum::actingAs($teacherB);
        $this->postJson("/api/discussions/{$post->discussion_post_id}/moderate", ['action' => 'lock'])->assertForbidden();

        Sanctum::actingAs($teacherA);
        $this->postJson("/api/discussions/{$post->discussion_post_id}/moderate", ['action' => 'lock'])->assertOk();
        $this->assertTrue($post->fresh()->is_locked);

        // Locked: the student can no longer reply.
        Sanctum::actingAs($student);
        $this->postJson("/api/discussions/{$post->discussion_post_id}/comments", ['body' => 'More please'])->assertForbidden();
    }

    public function test_report_is_deduplicated_and_reaches_moderators_queue(): void
    {
        $author = $this->student($this->courseA);
        $reporter = $this->student($this->courseA);
        $teacher = $this->teacher($this->courseA);
        $post = $this->ask($author, $this->courseA);

        Sanctum::actingAs($reporter);
        $this->postJson("/api/discussions/{$post->discussion_post_id}/report", ['reason' => 'spam'])->assertSuccessful();
        $this->postJson("/api/discussions/{$post->discussion_post_id}/report", ['reason' => 'spam'])->assertSuccessful();
        $this->assertSame(1, DiscussionReport::count());

        $this->actingAs($teacher)->get(route('discussions.reports'))->assertOk()->assertSee($post->title);
        $this->actingAs($this->admin)->get(route('discussions.index'))->assertOk()->assertSee($post->title);
    }

    // Calendar --------------------------------------------------------------------

    public function test_course_events_and_deadlines_are_only_visible_to_that_course(): void
    {
        $studentA = $this->student($this->courseA);
        $studentB = $this->student($this->courseB);

        Event::create(['event_code' => 'EVT-T1', 'title' => 'Course A midterm', 'category' => 'Exam', 'event_type' => 'exam', 'audience' => 'all',
            'course_id' => $this->courseA->course_id, 'starts_at' => now()->addDays(3), 'created_by' => $this->admin->id]);
        Event::create(['event_code' => 'EVT-T2', 'title' => 'Khmer New Year', 'category' => 'Campus', 'event_type' => 'holiday', 'audience' => 'all',
            'all_day' => true, 'starts_at' => now()->addDays(5)->startOfDay(), 'created_by' => $this->admin->id]);
        Event::create(['event_code' => 'EVT-T3', 'title' => 'Staff meeting', 'category' => 'Campus', 'event_type' => 'event', 'audience' => 'staff',
            'starts_at' => now()->addDays(4), 'created_by' => $this->admin->id]);
        Homework::create(['course_id' => $this->courseA->course_id, 'created_by' => $this->admin->id, 'title' => 'Essay one',
            'instructions' => 'Write it', 'due_at' => now()->addDays(2), 'max_points' => 10, 'is_published' => true]);

        $range = '?start='.now()->toDateString().'&end='.now()->addDays(10)->toDateString();

        Sanctum::actingAs($studentA);
        $titles = collect($this->getJson('/api/calendar'.$range)->assertOk()->json('data'))->pluck('title');
        $this->assertTrue($titles->contains('Course A midterm'));
        $this->assertTrue($titles->contains('Khmer New Year'));
        $this->assertTrue($titles->contains('Assignment: Essay one'));
        $this->assertFalse($titles->contains('Staff meeting'));

        Sanctum::actingAs($studentB);
        $titles = collect($this->getJson('/api/calendar'.$range)->assertOk()->json('data'))->pluck('title');
        $this->assertFalse($titles->contains('Course A midterm'));
        $this->assertFalse($titles->contains('Assignment: Essay one'));
        $this->assertTrue($titles->contains('Khmer New Year'));

        // The public events API follows the same rules (guests: everyone-events only).
        $this->app['auth']->forgetGuards();
        $public = collect($this->getJson('/api/events')->assertOk()->json('data'))->pluck('title');
        $this->assertTrue($public->contains('Khmer New Year'));
        $this->assertFalse($public->contains('Course A midterm'));
        $this->assertFalse($public->contains('Staff meeting'));

        // Type filter.
        Sanctum::actingAs($studentA);
        $only = collect($this->getJson('/api/calendar'.$range.'&type=holiday')->json('data'))->pluck('type')->unique()->values()->all();
        $this->assertSame(['holiday'], $only);
    }

    public function test_calendar_works_when_a_range_has_no_deadlines_or_events(): void
    {
        Sanctum::actingAs($this->student($this->courseA));
        $this->getJson('/api/calendar?start=2099-01-01&end=2099-01-31')->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($this->admin)->get(route('calendar.index'))->assertOk();
        $this->actingAs($this->admin)->getJson(route('calendar.feed', ['start' => '2099-01-01', 'end' => '2099-01-31']))->assertOk();
    }

    public function test_admin_manages_calendar_and_students_cannot(): void
    {
        $student = $this->student($this->courseA);

        $this->actingAs($this->admin)->get(route('calendar.index'))->assertOk()->assertSee('ប្រតិទិនសិក្សា');
        $this->actingAs($this->admin)->post(route('calendar.events.store'), [
            'title' => 'Final exams', 'event_type' => 'exam', 'audience' => 'students', 'all_day' => '1',
            'starts_on' => now()->addWeek()->toDateString(), 'ends_on' => now()->addWeeks(2)->toDateString(),
        ])->assertRedirect();
        $event = Event::where('title', 'Final exams')->firstOrFail();
        $this->assertSame('Exam', $event->category);
        $this->assertTrue(AuditLog::where('action', 'calendar.event_created')->exists());

        $this->actingAs($this->admin)->getJson(route('calendar.feed', ['start' => now()->toDateString(), 'end' => now()->addMonth()->toDateString()]))
            ->assertOk()->assertJsonFragment(['title' => 'Final exams']);

        $this->actingAs($student)->post(route('calendar.events.store'), ['title' => 'x'])->assertForbidden();
    }

    public function test_semesters_must_fit_year_and_cannot_overlap_or_delete_with_history(): void
    {
        $year = AcademicYear::create(['year_name' => '2030-2031', 'start_date' => '2030-10-01', 'end_date' => '2031-07-31', 'is_active' => false]);

        $this->actingAs($this->admin)->post(route('semesters.store'), [
            'academic_year_id' => $year->academic_year_id, 'semester_name' => 'Semester 1', 'start_date' => '2030-10-01', 'end_date' => '2031-02-28',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('semesters.store'), [
            'academic_year_id' => $year->academic_year_id, 'semester_name' => 'Semester 2', 'start_date' => '2031-02-01', 'end_date' => '2031-07-31',
        ])->assertSessionHasErrors('start_date');
        $this->actingAs($this->admin)->post(route('semesters.store'), [
            'academic_year_id' => $year->academic_year_id, 'semester_name' => 'Summer', 'start_date' => '2031-07-01', 'end_date' => '2031-09-30',
        ])->assertSessionHasErrors('start_date');

        $semester = Semester::where('semester_name', 'Semester 1')->where('academic_year_id', $year->academic_year_id)->firstOrFail();
        $student = Student::firstOrFail();
        Enrollment::create(['student_id' => $student->student_id, 'course_id' => $this->courseA->course_id, 'enrollment_date' => '2030-10-05',
            'status' => 'studying', 'academic_year_id' => $year->academic_year_id, 'semester_id' => $semester->semester_id]);

        $this->actingAs($this->admin)->delete(route('semesters.destroy', $semester))->assertSessionHasErrors('semester');
        $this->assertModelExists($semester);

        $this->actingAs($this->admin)->post(route('semesters.activate', $semester))->assertSessionHasNoErrors();
        $this->assertTrue($semester->fresh()->is_active);
        $this->assertSame(1, Semester::where('is_active', true)->count());
    }

    // Notifications, settings, audit ------------------------------------------------

    public function test_users_only_read_their_own_notifications(): void
    {
        $student = $this->student($this->courseA);
        $teacher = $this->teacher($this->courseA);
        $this->ask($student, $this->courseA);
        $id = $teacher->notifications()->value('id');

        Sanctum::actingAs($student);
        $this->postJson("/api/notifications/{$id}/read")->assertNotFound();

        Sanctum::actingAs($teacher);
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 1);
        $this->postJson("/api/notifications/{$id}/read")->assertOk()->assertJsonPath('unread_count', 0);

        $this->actingAs($teacher)->get(route('notifications.index'))->assertOk();
    }

    public function test_settings_page_changes_registration_mode_and_is_audited(): void
    {
        $this->actingAs($this->admin)->get(route('settings.index'))->assertOk();

        $superAdmin = User::whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))->first()
            ?? $this->role(User::factory()->create(), 'super-admin');
        $this->actingAs($superAdmin)->put(route('settings.update'), [
            'registration_mode' => 'closed', 'institution_name' => 'LearnCore University', 'calendar_reminder_days' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertSame('closed', Setting::registrationMode());
        $this->assertTrue(AuditLog::where('action', 'settings.updated')->exists());
        $this->postJson('/api/register', [
            'name' => 'New Person', 'email' => 'new@example.com', 'password' => 'Password123!', 'password_confirmation' => 'Password123!',
        ])->assertForbidden();

        $this->actingAs($superAdmin)->get(route('audit-logs.index'))->assertOk()->assertSee('settings.updated');
        $student = $this->student($this->courseA);
        $this->actingAs($student)->get(route('audit-logs.index'))->assertForbidden();
    }

    public function test_reminder_command_notifies_once(): void
    {
        $student = $this->student($this->courseA);
        Homework::create(['course_id' => $this->courseA->course_id, 'created_by' => $this->admin->id, 'title' => 'Lab report',
            'instructions' => 'Due soon', 'due_at' => now()->addHours(20), 'max_points' => 10, 'is_published' => true]);

        $this->artisan('calendar:send-reminders', ['--days' => 1])->assertSuccessful();
        $this->artisan('calendar:send-reminders', ['--days' => 1])->assertSuccessful();

        $reminders = $student->notifications()->get()->filter(fn ($n) => ($n->data['kind'] ?? '') === 'calendar.reminder');
        $this->assertCount(1, $reminders);
    }
}
