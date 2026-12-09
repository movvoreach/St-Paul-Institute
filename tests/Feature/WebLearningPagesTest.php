<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\DiscussionPost;
use App\Models\Homework;
use App\Models\Quiz;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Web admin: assignments, exams, progress and discussions are real pages now (no dashboard redirect). */
class WebLearningPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
    }

    public function test_every_learning_page_opens(): void
    {
        $this->actingAs($this->admin);
        foreach (['/assignments' => 'បញ្ជីកិច្ចការ', '/exams' => 'បញ្ជីតេស្ត', '/progress' => 'វគ្គសិក្សាទាំងអស់', '/discussions' => 'វេទិកាពិភាក្សា'] as $url => $text) {
            $this->get($url)->assertOk()->assertSee($text);
        }
        $course = Course::firstOrFail();
        $this->get('/progress?course_id='.$course->course_id)->assertOk()->assertSee('និស្សិតក្នុងវគ្គ');
        if ($quiz = Quiz::first()) {
            $this->get('/exams/'.$quiz->id)->assertOk()->assertSee($quiz->title);
        }
    }

    public function test_admin_creates_and_deletes_an_assignment(): void
    {
        Storage::fake();
        $course = Course::firstOrFail();
        $this->actingAs($this->admin)->post('/assignments', [
            'course_id' => $course->course_id, 'title' => 'Web admin homework', 'max_points' => 20,
            'due_at' => now()->addWeek()->format('Y-m-d\TH:i'), 'attachment' => UploadedFile::fake()->create('brief.pdf', 10),
        ])->assertRedirect()->assertSessionHas('success');

        $homework = Homework::where('title', 'Web admin homework')->firstOrFail();
        $this->assertSame(20, $homework->max_points);
        Storage::assertExists($homework->attachment_path);

        $this->post('/assignments', ['course_id' => $course->course_id, 'title' => '', 'max_points' => 0])->assertSessionHasErrors(['title', 'max_points']);

        $this->delete('/assignments/'.$homework->id)->assertRedirect();
        $this->assertModelMissing($homework);
    }

    public function test_staff_reply_pin_and_hide_a_discussion(): void
    {
        $post = DiscussionPost::firstOrFail();
        $this->actingAs($this->admin);

        $this->get('/discussions/'.$post->discussion_post_id)->assertOk()->assertSee($post->title);
        $this->post("/discussions/{$post->discussion_post_id}/reply", ['body' => 'Answer from the admin'])->assertRedirect();
        $this->assertDatabaseHas('discussion_comments', ['discussion_post_id' => $post->discussion_post_id, 'body' => 'Answer from the admin', 'user_id' => $this->admin->id]);

        $this->patch('/discussions/'.$post->discussion_post_id, ['action' => 'hide'])->assertRedirect();
        $this->assertSame('hidden', $post->fresh()->status);
        $this->patch('/discussions/'.$post->discussion_post_id, ['action' => 'unpin'])->assertRedirect();
        $this->assertFalse($post->fresh()->is_pinned);
    }

    public function test_permissions_are_enforced(): void
    {
        $support = User::factory()->create();
        $support->roles()->sync([Role::where('slug', 'support')->firstOrFail()->id]);
        $this->actingAs($support);

        // support has progress.view but not assignments / quizzes / contents.
        $this->get('/progress')->assertOk();
        $this->get('/assignments')->assertForbidden();
        $this->get('/exams')->assertForbidden();
        $this->get('/discussions')->assertOk(); // support may read the forum (read-only)…
        $this->post('/discussions', [])->assertForbidden(); // …but not post

        // instructor can read the forum but not hide or delete posts.
        $teacher = User::where('email', 'teacher@example.com')->firstOrFail();
        $post = DiscussionPost::firstOrFail();
        $this->actingAs($teacher);
        $this->get('/assignments')->assertOk();
        $this->delete('/discussions/'.$post->discussion_post_id)->assertForbidden();
    }
}
