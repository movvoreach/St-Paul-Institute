<?php

namespace Tests\Feature;

use App\Models\{Course, Student, User, Enrollment};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollaborationTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_messages_meetings_and_activity_are_scoped(): void
    {
        $this->seed(DatabaseSeeder::class);
        foreach (Course::has('teachers')->get() as $course) {
            $teacher = User::whereIn('email',$course->teachers()->pluck('teachers.email'))->first();
            $roster = Student::whereIn('student_id',Enrollment::where('course_id',$course->getKey())
                ->where('status','!=','dropped')->pluck('student_id'))->pluck('email');
            $student = User::whereIn('email',$roster)->first();
            $outside = User::whereNotIn('email',$roster)->whereHas('roles',fn($q)=>$q->where('slug','student'))->first();
            if ($teacher?->hasRole(['instructor','teacher']) && $student && $outside) break;
        }
        $id = $course->getKey();
        $base = "/api/courses/$id";
        $url = "/collaboration?course=$id&peer=$student->id";
        $this->actingAs($teacher)->get($url)->assertOk();
        $this->getJson('/api/teacher/classes')->assertOk()->assertJsonMissingPath('data.0.room');
        $this->getJson('/api/teacher/attendance')->assertNotFound();
        $this->get('/promotions')->assertNotFound();
        $this->get('/attendances')->assertNotFound();
        $this->get('/reports/attendance')->assertNotFound();
        $this->post("/collaboration/$id/announcements",['body'=>'Exam tomorrow'])->assertRedirect();
        $this->actingAs($student)->getJson("$base/study")->assertOk()->assertJsonPath('announcements.0.body','Exam tomorrow');
        $this->getJson('/api/my/results')->assertOk()->assertJsonMissingPath('data.summary.cgpa')
            ->assertJsonMissingPath('data.student.admission_year')->assertJsonMissingPath('data.terms.0.gpa');
        $this->postJson("$base/review",['rating'=>6])->assertUnprocessable();
        $this->postJson("$base/review",['rating'=>4,'body'=>'Helpful'])->assertOk();
        $this->postJson("$base/review",['rating'=>5,'body'=>'Excellent'])->assertOk();
        $this->assertDatabaseCount('course_reviews',1);
        $this->actingAs($outside)->getJson("$base/study")->assertForbidden();
        $this->postJson("$base/review",['rating'=>5])->assertForbidden();
        $this->actingAs($teacher)->get($url)->assertOk()->assertSee('Excellent');
        $meeting = ['title'=>'Lecture','url'=>'https://meet.google.com/abc-defg-hij','start'=>now('Asia/Phnom_Penh')->addDay()->format('Y-m-d\TH:i'),'minutes'=>45];
        $this->postJson("/collaboration/$id/meetings",['url'=>'https://meet.google.com.example.org/']+$meeting)->assertUnprocessable();
        $this->post("/collaboration/$id/meetings",$meeting)->assertRedirect();
        $this->actingAs($student)->getJson("$base/collaboration")->assertOk()->assertJsonPath('meetings.0.title','Lecture');
        $this->postJson("$base/messages",['peer'=>$teacher->id,'body'=>'private question'])->assertCreated();
        $this->postJson("$base/messages",['peer'=>$outside->id,'body'=>'other'])->assertForbidden();
        $this->actingAs($outside)->getJson("$base/collaboration")->assertForbidden();
        $this->actingAs($teacher)->get($url)->assertOk()->assertSee('private question');
        $this->post("/collaboration/$id/messages",['peer'=>$student->id,'body'=>'private answer'])->assertRedirect();
        $this->delete("/collaboration/$id/meetings/1")->assertRedirect();
        $this->actingAs($student)->getJson("$base/collaboration?peer=$teacher->id")
            ->assertJsonPath('messages.1.body','private answer')->assertJsonCount(0,'meetings');
    }
}
