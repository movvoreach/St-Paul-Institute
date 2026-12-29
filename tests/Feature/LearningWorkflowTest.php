<?php

namespace Tests\Feature;

use App\Models\{Course, User, Student, Enrollment, ContentLesson};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LearningWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(string $role): User
    {
        $user = User::whereEmail($role.'@example.com')->firstOrFail();
        Sanctum::actingAs($user);
        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->loginAs('admin');
    }

    public function test_curriculum_order_and_cycles(): void
    {
        [$a,$b] = Course::limit(2)->pluck('course_id');
        $this->putJson("/api/courses/$a/prerequisites", ['ids' => [$b]])->assertOk();
        $this->putJson("/api/courses/$b/prerequisites", ['ids' => [$a]])->assertUnprocessable();
        $path = "/api/courses/$a";
        foreach (['First chapter','Second chapter'] as $title) {
            $this->postJson("$path/modules", compact('title'))->assertCreated();
        }
        $groups = collect($this->getJson("$path/curriculum")->json('data'))->reverse()->values()
            ->map(fn ($g) => ['number' => $g['module_number'], 'ids' => array_column($g['lessons'], 'id')]);
        $this->putJson("$path/curriculum", compact('groups'))->assertOk()->assertJsonPath('data.0.title', 'Second chapter');
        $this->loginAs('student');
        $this->putJson("$path/curriculum", compact('groups'))->assertForbidden();
    }

    private function enrolledLesson(): ContentLesson
    {
        $student = Student::whereEmail('student@example.com')->firstOrFail();
        return ContentLesson::whereIn('course_id', $student->enrollments()->pluck('course_id'))
            ->where('visibility', 'visible')->firstOrFail();
    }

    public function test_lesson_lock_and_private_files(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $lesson = $this->enrolledLesson();
        $url = '/api/lessons/'.$lesson->getKey();
        $this->patchJson("$url/access", ['locked'=>true])->assertOk();
        $this->loginAs('student');
        $this->getJson($url)->assertForbidden();
        $this->postJson("$url/complete")->assertForbidden();
        $this->loginAs('admin');
        $id = $this->postJson("/api/courses/$lesson->course_id/lessons", [
            'title'=>'Reading', 'module_number'=>$lesson->module_number,
            'attachments'=>[\Illuminate\Http\UploadedFile::fake()->create('text.pdf', 10, 'application/pdf')],
        ])->assertCreated()->json('data.id');
        $this->loginAs('student');
        $link = $this->getJson("/api/lessons/$id")->assertOk()->json('data.metadata.attachments.0.url');
        $this->get($link)->assertOk();
        $this->get(strtok($link, '?'))->assertForbidden();
    }

    public function test_progress_uses_visible_lessons_and_records_activity(): void
    {
        $l = $this->enrolledLesson();
        $l->update(['content_type'=>'lesson']);
        ContentLesson::whereCourseId($l->course_id)->whereKeyNot($l->getKey())->update(['visibility'=>'hidden']);
        $this->loginAs('student');
        $base = '/api/lessons/'.$l->getKey();
        $this->postJson("$base/activity", ['watched_percent'=>101])->assertUnprocessable();
        $this->postJson("$base/activity")->assertOk();
        $this->travel(15)->seconds();
        $this->postJson("$base/activity")->assertOk()->assertJsonPath('data.study_seconds',15);
        $this->postJson("$base/complete")->assertOk();
        $this->getJson("/api/courses/$l->course_id/progress")->assertOk()
            ->assertJsonPath('data.percentage',100)->assertJsonPath('data.remaining_lessons',[])
            ->assertJsonPath('data.completed_count',1)->assertJsonPath('data.complete',true);
    }

    public function test_quiz_answers_time_and_grading(): void
    {
        $id = $this->postJson('/api/quizzes', [
            'course_id'=>$this->enrolledLesson()->course_id, 'title'=>'Assessment', 'time_limit_minutes'=>1,
            'questions'=>[
                ['question'=>'Two plus two','kind'=>'short','answer_text'=>'four'],
                ['question'=>'Three is odd','kind'=>'boolean','correct_index'=>0],
                ['question'=>'Choose A','options'=>['A','B'],'correct_index'=>0],
            ],
        ])->assertCreated()->json('data.id');
        $path = "/api/quizzes/$id";
        $this->loginAs('student');
        $quiz = $this->postJson("$path/start")->assertOk()->assertJsonMissingPath('data.questions.0.answer_text')
            ->assertJsonMissingPath('data.questions.1.correct_index')->json('data.questions');
        $answers = [
            ['question_id'=>$quiz[0]['id'],'text'=>'Four'],
            ['question_id'=>$quiz[1]['id'],'selected_index'=>0],
            ['question_id'=>$quiz[2]['id'],'selected_index'=>0],
        ];
        $this->postJson("$path/attempts", compact('answers'))->assertCreated()->assertJsonPath('data.percent',100);
        $this->postJson("$path/attempts", compact('answers'))->assertUnprocessable();
        $this->postJson("$path/start")->assertOk();
        $this->travel(2)->minutes();
        $this->postJson("$path/attempts", compact('answers'))->assertUnprocessable();
        $this->loginAs('admin');
        $this->deleteJson($path)->assertConflict();
    }

    public function test_assignment_late_upload_and_grading(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $input = ['title'=>'Review','course_id'=>$this->enrolledLesson()->course_id,'max_points'=>12,'due_at'=>now()->subHour()->toISOString()];
        $closed = $this->postJson('/api/homework', $input + ['allow_late'=>false])->assertCreated()->json('data.id');
        $id = $this->postJson('/api/homework', $input + ['allow_late'=>true])->assertCreated()->json('data.id');
        $this->loginAs('student');
        $this->postJson("/api/homework/$closed/submit", ['answer_text'=>'Late'])->assertUnprocessable();
        $url = "/api/homework/$id/submit";
        $this->postJson($url, ['file'=>\Illuminate\Http\UploadedFile::fake()->create('invalid.exe')])->assertUnprocessable();
        $sid = $this->postJson($url, ['file'=>\Illuminate\Http\UploadedFile::fake()->create('work.pdf', 5, 'application/pdf')])
            ->assertCreated()->assertJsonPath('data.status','late')->json('data.id');
        $grade = "/api/homework-submissions/$sid/grade";
        $this->postJson($grade, ['grade'=>11])->assertForbidden();
        $this->loginAs('admin');
        $this->postJson($grade, ['grade'=>13])->assertUnprocessable();
        $this->postJson($grade, ['grade'=>11,'feedback'=>'Well done'])->assertOk();
        $this->deleteJson("/api/homework/$id")->assertConflict();
        $this->loginAs('student');
        $this->postJson($url, ['answer_text'=>'Replace'])->assertUnprocessable();
        $this->getJson("/api/homework/$id")->assertJsonPath('data.my_submission.feedback','Well done');
    }

    public function test_lesson_thread_like_reply_and_moderation(): void
    {
        $lesson = $this->enrolledLesson();
        $this->loginAs('student');
        $id = $this->postJson('/api/discussions', [
            'course_id'=>$lesson->course_id, 'content_lesson_id'=>$lesson->getKey(),
            'title'=>'Lesson question', 'type'=>'question','body'=>'Can you explain the first step?',
        ])->assertCreated()->assertJsonPath('data.lesson.id',$lesson->getKey())->json('data.id');
        $url = "/api/discussions/$id";
        $this->postJson("$url/moderate", ['action'=>'lock'])->assertForbidden();
        $this->loginAs('admin');
        $cid = $this->postJson("$url/comments", ['body'=>'Start with the introduction.'])->assertCreated()->json('comment_id');
        $this->loginAs('student');
        $this->putJson("$url/like")->assertOk()->assertJsonPath('data.likes',1);
        $this->putJson("$url/like")->assertJsonPath('data.likes',1);
        $this->putJson("$url/like/$cid")->assertOk()->assertJsonPath('data.comments.0.liked',true);
        $this->deleteJson("$url/like/$cid")->assertJsonPath('data.comments.0.likes',0);
        $this->postJson("/api/discussion-comments/$cid/report", ['reason'=>'other','details'=>'Please review this reply.'])->assertCreated();
        $this->loginAs('admin');
        $this->postJson("$url/moderate", ['action'=>'lock'])->assertOk();
    }

    public function test_instructor_approval_assignment_and_bank_permissions(): void
    {
        $teacher = User::factory()->create();
        $teacher->roles()->sync([\App\Models\Role::where('slug','instructor')->value('id')]);
        $profile = \App\Models\Teacher::create(['email'=>$teacher->email,'teacher_code'=>'TEST-INSTRUCTOR','first_name'=>'Test']);
        Sanctum::actingAs($teacher);
        $id = $this->postJson('/api/courses', [
            'course_category_id'=>Course::first()->course_category_id, 'course_name'=>'Instructor draft',
        ])->assertCreated()->assertJsonPath('data.approval_status','draft')->json('data.id');
        $path = "/api/courses/$id";
        $this->assertDatabaseHas('course_teacher',['teacher_id'=>$profile->getKey(),'course_id'=>$id]);
        $this->getJson("$path/question-bank")->assertOk();
        $this->getJson('/api/courses/'.Course::first()->getKey().'/question-bank')->assertForbidden();
        $this->postJson("$path/workflow", ['action'=>'submit'])->assertOk();
        $this->postJson("$path/workflow", ['action'=>'approve'])->assertForbidden();
        $this->loginAs('admin');
        $this->postJson("$path/workflow", ['action'=>'approve'])->assertOk()->assertJsonPath('data.approval_status','approved');
        $this->loginAs('student');
        $this->getJson("$path/question-bank")->assertForbidden();
    }

    public function test_course_workflow(): void
    {
        $input = ['course_category_id' => Course::first()->course_category_id, 'course_name' => 'Audit lab', 'level' => 'advanced'];
        $id = $this->postJson('/api/courses', $input)->assertCreated()->json('data.id');
        $path = "/api/courses/$id";
        $this->getJson('/api/courses?q=Audit&level=advanced&per_page=8')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->putJson($path, $input + ['description' => 'Updated'])->assertOk()->assertJsonPath('data.description', 'Updated');
        $this->postJson("$path/workflow", ['action' => 'archive'])->assertOk()->assertJsonPath('data.archived', true);
        $this->postJson("$path/workflow", ['action' => 'restore'])->assertOk();
        $this->loginAs('student');
        $this->postJson("$path/workflow", ['action' => 'archive'])->assertForbidden();
        $this->getJson('/api/courses?per_page=500')->assertUnprocessable();
    }
}
