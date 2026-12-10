<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Teacher workspace on the dashboard: own courses only, grading queue, at-risk students, deadlines. */
class TeacherDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_sees_own_workload(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::where('email', 'teacher@example.com')->firstOrFail();
        $mine = Course::orderBy('course_id')->firstOrFail();
        $other = Course::create(['course_code' => 'NOT-MINE', 'course_name' => 'Someone else\'s course', 'course_category_id' => $mine->course_category_id]);

        // A homework this teacher wrote makes the course theirs; due in 3 days.
        $hw = Homework::create(['course_id' => $mine->course_id, 'created_by' => $teacher->id, 'title' => 'Essay One', 'due_at' => now()->addDays(3), 'max_points' => 10, 'is_published' => true]);

        $learner = User::factory()->create(['name' => 'Waiting Learner']);
        $student = Student::create(['student_code' => 'STU-TD1', 'first_name' => 'ស', 'first_name_latin' => 'Risky', 'email' => $learner->email, 'status' => 'active']);
        Enrollment::create(['student_id' => $student->student_id, 'course_id' => $mine->course_id, 'enrollment_date' => now()->subMonth()->toDateString(), 'status' => 'studying']);
        HomeworkSubmission::create(['homework_id' => $hw->id, 'user_id' => $learner->id, 'answer_text' => 'x', 'status' => 'submitted', 'submitted_at' => now()->subDay()]);
        foreach (['absent', 'absent', 'present', 'absent'] as $i => $status) {
            Attendance::create(['course_id' => $mine->course_id, 'student_id' => $student->student_id, 'attended_on' => now()->subDays($i + 1)->toDateString(), 'status' => $status]);
        }

        $page = $this->actingAs($teacher)->get(route('dashboard'))->assertOk();
        $page->assertSee($mine->course_code)
            ->assertSee('Waiting Learner')          // grading queue
            ->assertSee('Essay One')                // due soon
            ->assertSee('Risky')->assertSee('25%')  // at risk: 1 of 4
            ->assertSee('មិនទាន់កត់វត្តមាន');      // no roll call today

        $ws = $page->viewData('workspace');
        $this->assertFalse($ws['courses']->contains(fn ($c) => $c['course']->course_id === $other->course_id), 'Only the teacher\'s own courses.');
        $this->assertGreaterThanOrEqual(1, $ws['queue_total']);
        $this->assertSame(HomeworkSubmission::where('status', 'submitted')->whereIn('homework_id', Homework::whereIn('course_id', $ws['courses']->pluck('course.course_id'))->pluck('id'))->count(), $ws['queue_total']);
    }

    public function test_admin_dashboard_has_no_teacher_workspace(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertNull($this->actingAs($admin)->get(route('dashboard'))->assertOk()->viewData('workspace'));
    }
}
