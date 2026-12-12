<?php

namespace Tests\Feature;

use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CurriculumApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $role): void
    {
        Sanctum::actingAs(User::where('email', "{$role}@example.com")->firstOrFail());
    }

    public function test_admin_can_add_a_chapter_and_lesson_and_students_see_it(): void
    {
        $this->as('admin');
        $course = Course::create(['course_category_id' => 1, 'course_code' => 'CRS-T1', 'course_name' => 'Test course']);

        $module = $this->postJson("/api/courses/{$course->course_id}/modules", ['title' => 'Getting started'])
            ->assertCreated()->json('data');
        $this->assertSame(1, $module['module_number']);

        $this->postJson("/api/courses/{$course->course_id}/lessons", [
            'module_number' => 1,
            'title' => 'Welcome to the course',
            'body' => 'Read this first.',
            'duration_minutes' => 10,
        ])->assertCreated();

        $curriculum = $this->getJson("/api/courses/{$course->course_id}/curriculum")->assertOk()->json('data');
        $this->assertSame('Getting started', $curriculum[0]['title']);
        $this->assertSame('Welcome to the course', $curriculum[0]['lessons'][0]['title']);

        // The public lesson list (what students use) shows the new lesson with its text.
        $this->getJson("/api/courses/{$course->course_id}/lessons")->assertOk()
            ->assertJsonPath('data.0.title', 'Welcome to the course')
            ->assertJsonPath('data.0.body', 'Read this first.');
    }

    public function test_video_lessons_need_a_url_and_unknown_chapters_are_rejected(): void
    {
        $this->as('admin');
        $course = Course::create(['course_category_id' => 1, 'course_code' => 'CRS-T2', 'course_name' => 'Test course 2']);
        $this->postJson("/api/courses/{$course->course_id}/modules", ['title' => 'Ch 1'])->assertCreated();

        $this->postJson("/api/courses/{$course->course_id}/lessons", ['module_number' => 1, 'title' => 'Video', 'content_type' => 'video'])
            ->assertUnprocessable()->assertJsonValidationErrors('video_url');
        $this->postJson("/api/courses/{$course->course_id}/lessons", ['module_number' => 9, 'title' => 'Lost lesson'])
            ->assertUnprocessable()->assertJsonValidationErrors('module_number');
    }

    public function test_students_cannot_edit_curriculum(): void
    {
        $this->as('student');
        $course = Course::firstOrFail();
        $this->getJson("/api/courses/{$course->course_id}/curriculum")->assertForbidden();
        $this->postJson("/api/courses/{$course->course_id}/modules", ['title' => 'Hack'])->assertForbidden();
        $lesson = ContentLesson::first();
        if ($lesson) {
            $this->deleteJson("/api/lessons/{$lesson->content_lesson_id}")->assertForbidden();
        }
    }

    public function test_uploaded_lesson_video_is_playable_with_a_private_signed_url(): void
    {
        Storage::fake('public');
        $this->as('admin');

        $lesson = ContentLesson::firstOrFail();
        Storage::disk('public')->put('content/videos/lecture.mp4', 'video bytes');
        $lesson->update(['metadata' => array_merge($lesson->metadata ?? [], [
            'video' => ['source' => 'upload', 'upload_path' => 'content/videos/lecture.mp4'],
        ])]);

        $response = $this->getJson("/api/lessons/{$lesson->content_lesson_id}")->assertOk();
        $videoUrl = $response->json('data.videoUrl');
        $this->assertNotEmpty($videoUrl);
        $this->assertStringContainsString('signature=', $videoUrl);
        $this->assertNull($response->json('data.metadata.video.upload_path'));

        $streamPath = parse_url($videoUrl, PHP_URL_PATH) . '?' . parse_url($videoUrl, PHP_URL_QUERY);
        $streamResponse = $this->get($streamPath)->assertOk();
        $this->assertStringContainsString('private', $streamResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $streamResponse->headers->get('Cache-Control'));
        $this->get('/api/lessons/' . $lesson->content_lesson_id . '/video')->assertForbidden();
    }

    public function test_deleting_a_course_in_use_is_refused_but_an_empty_one_is_deleted(): void
    {
        $this->as('admin');
        $used = Course::whereHas('enrollments')->firstOrFail();
        $this->deleteJson("/api/courses/{$used->course_id}")->assertStatus(409);
        $this->assertNotNull(Course::find($used->course_id));

        $empty = Course::create(['course_category_id' => 1, 'course_code' => 'CRS-T3', 'course_name' => 'Empty']);
        $this->deleteJson("/api/courses/{$empty->course_id}")->assertOk();
        $this->assertNull(Course::find($empty->course_id));
    }
}
