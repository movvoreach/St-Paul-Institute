<?php

namespace Tests\Feature;

use App\Models\ContentLesson;
use App\Models\CourseModule;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A lesson can hold several videos. */
class LessonVideosTest extends TestCase
{
    use RefreshDatabase;

    private ContentLesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->lesson = ContentLesson::where('content_type', 'video')->whereNotNull('video_url')->firstOrFail();
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail());
    }

    private function save(array $videos)
    {
        return $this->put(route('lessons.videos.update', $this->lesson), ['videos' => $videos]);
    }

    public function test_page_lists_the_current_video(): void
    {
        $this->get(route('lessons.videos.edit', $this->lesson))->assertOk()->assertSee($this->lesson->video_url);
        $this->get(route('courses.modules.index', $this->lesson->course_id))->assertOk()->assertSee(route('lessons.videos.edit', $this->lesson));
    }

    public function test_first_row_is_the_main_video_and_the_api_returns_the_rest(): void
    {
        $this->save([
            ['title' => 'Intro', 'url' => 'https://youtu.be/aaaaaaaaaaa', 'minutes' => 5],
            ['title' => '', 'url' => '', 'minutes' => ''],
            ['title' => 'Practice', 'url' => 'https://example.com/b.mp4', 'minutes' => ''],
        ])->assertSessionHasNoErrors()->assertRedirect(route('courses.modules.index', $this->lesson->course_id));

        $lesson = $this->lesson->fresh();
        $this->assertSame('https://youtu.be/aaaaaaaaaaa', $lesson->video_url);
        $this->assertSame(5, (int) $lesson->duration_minutes);
        $this->assertSame(['Intro', 'Practice'], array_column($lesson->linkedVideos(), 'title'));

        $this->getJson("/api/lessons/{$lesson->getKey()}")->assertOk()
            ->assertJsonPath('data.metadata.video.title', 'Intro')
            ->assertJsonPath('data.metadata.videos', [['title' => 'Practice', 'url' => 'https://example.com/b.mp4', 'minutes' => null]]);
    }

    public function test_bad_lists_are_refused(): void
    {
        $this->save([['title' => 'No link']])->assertSessionHasErrors('videos.0.url');
        $this->save([['url' => 'javascript:alert(1)']])->assertSessionHasErrors('videos.0.url');
        $this->save([])->assertSessionHasErrors('videos');
        $this->assertSame($this->lesson->video_url, $this->lesson->fresh()->video_url);
    }

    public function test_uploaded_video_stays_first(): void
    {
        $this->lesson->update(['video_url' => null, 'metadata' => ['private_files' => true, 'video' => ['upload_path' => 'content/videos/a.mp4']]]);
        $this->save([['title' => 'More', 'url' => 'https://example.com/b.mp4']])->assertSessionHasNoErrors();
        $lesson = $this->lesson->fresh();
        $this->assertNull($lesson->video_url);
        $this->assertSame('content/videos/a.mp4', $lesson->metadata['video']['upload_path']);
        $this->assertCount(1, $lesson->metadata['videos']);
    }

    public function test_students_cannot_change_videos(): void
    {
        $student = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))->firstOrFail();
        $this->actingAs($student)->save([['url' => 'https://example.com/b.mp4']]);
        $this->assertSame($this->lesson->video_url, $this->lesson->fresh()->video_url);
    }

    public function test_new_lesson_form_saves_extra_videos(): void
    {
        $module = CourseModule::firstOrFail();
        $this->post(route('lessons.store'), [
            'course_id' => $module->course_id, 'course_module_id' => $module->course_module_id, 'title' => 'Many videos',
            'body' => '<p>Lesson body text</p>', 'position' => 1, 'completion_type' => 'manual', 'status' => 'published',
            'content_type' => 'video', 'video_source' => 'youtube', 'video_url' => 'https://youtu.be/aaaaaaaaaaa',
            'videos' => [['title' => 'Two', 'url' => 'https://youtu.be/bbbbbbbbbbb', 'minutes' => 7], ['title' => '', 'url' => '']],
        ])->assertSessionHasNoErrors();
        $this->assertCount(2, ContentLesson::where('title', 'Many videos')->firstOrFail()->linkedVideos());
    }
}
