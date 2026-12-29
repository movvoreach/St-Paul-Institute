<?php

namespace Tests\Feature;

use App\Models\ContentLesson;
use App\Models\CourseModule;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The web "create lesson" form. */
class LessonFormTest extends TestCase
{
    use RefreshDatabase;

    private CourseModule $module;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->module = CourseModule::firstOrFail();
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail());
    }

    private function data(array $extra): array
    {
        return $extra + [
            'course_id' => $this->module->course_id, 'course_module_id' => $this->module->course_module_id,
            'title' => 'Form lesson', 'body' => '<p>Lesson body text</p>', 'position' => 1,
            'completion_type' => 'manual', 'status' => 'draft', 'video_source' => 'youtube',
        ];
    }

    public function test_form_opens_for_a_module(): void
    {
        $this->get(route('lessons.create', ['course_id' => $this->module->course_id, 'course_module_id' => $this->module->course_module_id]))
            ->assertOk()->assertSee('data-type="quiz"', false)->assertSee($this->module->title);
    }

    public function test_link_lesson_keeps_its_link(): void
    {
        $this->post(route('lessons.store'), $this->data(['content_type' => 'url', 'external_url' => 'https://meet.google.com/abc-defg-hij']))
            ->assertSessionHasNoErrors()->assertRedirect(route('courses.modules.index', $this->module->course_id));
        $this->assertSame('https://meet.google.com/abc-defg-hij', ContentLesson::where('title', 'Form lesson')->value('external_url'));
    }

    public function test_link_lesson_needs_a_web_link(): void
    {
        $this->post(route('lessons.store'), $this->data(['content_type' => 'url']))->assertSessionHasErrors('external_url');
        $this->post(route('lessons.store'), $this->data(['content_type' => 'url', 'external_url' => 'javascript:alert(1)']))->assertSessionHasErrors('external_url');
    }

    public function test_other_types_do_not_need_a_link(): void
    {
        $this->post(route('lessons.store'), $this->data(['content_type' => 'lesson', 'external_url' => '']))->assertSessionHasNoErrors();
        $this->post(route('lessons.store'), $this->data(['content_type' => 'video', 'title' => 'Form video', 'video_url' => 'https://youtu.be/abc']))->assertSessionHasNoErrors();
        $this->assertSame(2, ContentLesson::whereIn('title', ['Form lesson', 'Form video'])->count());
    }
}
