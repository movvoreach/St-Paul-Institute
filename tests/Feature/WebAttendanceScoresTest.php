<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\HomeworkSubmission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Web admin attendance (roll call) and scores (gradebook + grading) pages. */
class WebAttendanceScoresTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function support(): User
    {
        $user = User::factory()->create();
        $user->roles()->sync([Role::where('slug', 'support')->firstOrFail()->id]);

        return $user;
    }

    public function test_pages_open_instead_of_redirecting_to_the_dashboard(): void
    {
        $this->actingAs($this->admin);
        $this->get('/attendances')->assertOk()->assertSee('វត្តមាន')->assertSee('រក្សាទុកវត្តមាន');
        $this->get('/scores')->assertOk()->assertSee('សៀវភៅពិន្ទុ');
        $this->get('/scores?tab=grading')->assertOk()->assertSee('កិច្ចការរង់ចាំដាក់ពិន្ទុ');
    }

    public function test_admin_saves_and_updates_a_roll_call(): void
    {
        $courseId = Enrollment::value('course_id');
        $students = Enrollment::where('course_id', $courseId)->pluck('student_id')->unique()->values();
        $date = today()->subDay()->toDateString();
        $statuses = $students->mapWithKeys(fn ($id, $i) => [$id => $i === 0 ? 'absent' : 'present'])->all();

        $this->actingAs($this->admin)
            ->post('/attendances', ['course_id' => $courseId, 'date' => $date, 'status' => $statuses])
            ->assertRedirect(route('attendances.index', ['course_id' => $courseId, 'date' => $date]))
            ->assertSessionHas('success');

        $this->assertSame($students->count(), Attendance::where('course_id', $courseId)->whereDate('attended_on', $date)->count());
        $this->assertSame('absent', Attendance::where('course_id', $courseId)->where('student_id', $students[0])->whereDate('attended_on', $date)->value('status'));

        // Re-saving the same day overwrites, and "unrecorded" clears a record.
        $statuses[$students[0]] = 'late';
        if ($students->count() > 1) {
            $statuses[$students[1]] = 'unrecorded';
        }
        $this->post('/attendances', ['course_id' => $courseId, 'date' => $date, 'status' => $statuses])->assertRedirect();
        $this->assertSame('late', Attendance::where('course_id', $courseId)->where('student_id', $students[0])->whereDate('attended_on', $date)->value('status'));
        $this->assertSame(max(1, $students->count() - 1), Attendance::where('course_id', $courseId)->whereDate('attended_on', $date)->count());

        $this->get("/attendances?course_id={$courseId}&date={$date}")->assertOk()->assertSee('បានរក្សាទុក');
    }

    public function test_attendance_rejects_bad_input(): void
    {
        $courseId = Enrollment::value('course_id');
        $student = Enrollment::where('course_id', $courseId)->value('student_id');
        $this->actingAs($this->admin);

        $this->post('/attendances', ['course_id' => $courseId, 'date' => today()->addDay()->toDateString(), 'status' => [$student => 'present']])
            ->assertSessionHasErrors('date');
        $this->post('/attendances', ['course_id' => $courseId, 'date' => today()->toDateString(), 'status' => [$student => 'sleeping']])
            ->assertSessionHasErrors('status.'.$student);
        $this->post('/attendances', ['course_id' => $courseId, 'date' => today()->toDateString(), 'status' => [999999 => 'present']])
            ->assertStatus(422);
    }

    public function test_support_can_view_but_not_save_or_grade(): void
    {
        $courseId = Enrollment::value('course_id');
        $student = Enrollment::where('course_id', $courseId)->value('student_id');
        $this->actingAs($this->support());

        $this->get('/attendances')->assertOk()->assertSee('អ្នកអាចមើលបានតែប៉ុណ្ណោះ')->assertDontSee('រក្សាទុកវត្តមាន');
        $this->post('/attendances', ['course_id' => $courseId, 'date' => today()->toDateString(), 'status' => [$student => 'present']])->assertForbidden();

        $sub = HomeworkSubmission::where('status', '!=', 'graded')->firstOrFail();
        $this->post("/scores/{$sub->id}", ['grade' => 1])->assertForbidden();
    }

    public function test_admin_grades_homework_from_the_queue(): void
    {
        $sub = HomeworkSubmission::with('homework')->where('status', '!=', 'graded')->firstOrFail();
        $max = $sub->homework->max_points;
        $this->actingAs($this->admin);

        $this->post("/scores/{$sub->id}", ['grade' => $max + 1])->assertSessionHasErrors('grade');
        $this->post("/scores/{$sub->id}", ['grade' => $max, 'feedback' => 'Great work'])
            ->assertRedirect(route('scores.index', ['course_id' => $sub->homework->course_id, 'tab' => 'grading']));

        $sub->refresh();
        $this->assertSame('graded', $sub->status);
        $this->assertSame($max, (int) $sub->grade);
        $this->assertSame('Great work', $sub->feedback);
        $this->assertNotNull($sub->graded_at);

        // It left the queue and now counts in the gradebook.
        $this->get("/scores?course_id={$sub->homework->course_id}&tab=grading")->assertDontSee("sub-{$sub->id}\"", false);
    }
}
