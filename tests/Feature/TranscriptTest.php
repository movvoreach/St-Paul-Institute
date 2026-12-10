<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Students filters, selection and official academic transcripts (single, bulk, by course). */
class TranscriptTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->roles()->sync([Role::where('slug', 'admin')->value('id')]);
    }

    /** A student with a portal account and a clean, known two-year history. */
    private function studentWithHistory(): array
    {
        $student = Student::whereIn('email', User::pluck('email'))->firstOrFail();
        $user = User::where('email', $student->email)->firstOrFail();
        [$y1, $y2] = AcademicYear::orderBy('start_date')->take(2)->get()->all();
        $sem = DB::table('semesters')->orderBy('semester_id')->first();
        [$c1, $c2] = Course::orderBy('course_id')->take(2)->get()->all();

        Enrollment::where('student_id', $student->student_id)->delete();
        DB::table('attendances')->where('student_id', $student->student_id)->delete();
        DB::table('homework_submissions')->where('user_id', $user->id)->delete();
        DB::table('quiz_attempts')->where('user_id', $user->id)->delete();

        // Year 1: completed, graded through homework (90/100 -> 90 -> A).
        Enrollment::create(['student_id' => $student->student_id, 'course_id' => $c1->course_id, 'academic_year_id' => $y1->academic_year_id,
            'semester_id' => $sem->semester_id, 'enrollment_date' => $y1->start_date, 'status' => 'completed']);
        $hw = DB::table('homeworks')->insertGetId(['course_id' => $c1->course_id, 'created_by' => $this->admin->id, 'title' => 'Final project',
            'max_points' => 100, 'is_published' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('homework_submissions')->insert(['homework_id' => $hw, 'user_id' => $user->id, 'status' => 'graded', 'grade' => 90,
            'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        // Year 2: still studying -> IP, never a provisional grade.
        Enrollment::create(['student_id' => $student->student_id, 'course_id' => $c2->course_id, 'academic_year_id' => $y2->academic_year_id,
            'enrollment_date' => $y2->start_date, 'status' => 'studying']);

        return compact('student', 'user', 'y1', 'y2', 'sem', 'c1', 'c2');
    }

    private function snapshot(): array
    {
        return [
            Enrollment::orderBy('enrollment_id')->get()->toArray(),
            DB::table('homework_submissions')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all(),
            DB::table('quiz_attempts')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all(),
            Attendance::orderBy('id')->get()->toArray(),
        ];
    }

    // ---------- Filters ----------

    public function test_filter_by_course_lists_only_its_enrolled_students(): void
    {
        $course = Course::whereHas('enrollments')->firstOrFail();
        $enrolled = Enrollment::where('course_id', $course->course_id)->pluck('student_id')->unique();
        $outsider = Student::whereNotIn('student_id', $enrolled)->firstOrFail();

        $page = $this->actingAs($this->admin)->get('/students?course_id='.$course->course_id)->assertOk();
        $this->assertSame($enrolled->count(), $page->viewData('students')->total());
        $page->assertSee(Student::find($enrolled->first())->student_code)->assertDontSee($outsider->student_code);
    }

    public function test_year_and_semester_must_match_the_same_enrollment(): void
    {
        $h = $this->studentWithHistory();

        // Year 1 + semester: matches the Year 1 enrollment.
        $this->actingAs($this->admin)->get("/students?academic_year_id={$h['y1']->academic_year_id}&semester_id={$h['sem']->semester_id}&q={$h['student']->student_code}")
            ->assertOk()->assertSee($h['student']->student_code);
        // Year 2 + that semester: the Year 2 enrollment has no semester -> no match.
        $page = $this->get("/students?academic_year_id={$h['y2']->academic_year_id}&semester_id={$h['sem']->semester_id}&q={$h['student']->student_code}")->assertOk();
        $this->assertSame(0, $page->viewData('students')->total());
        $page->assertSee('No students match these filters');
    }

    public function test_reset_shows_everyone_and_filters_are_validated(): void
    {
        $page = $this->actingAs($this->admin)->get('/students')->assertOk();
        $this->assertSame(Student::count(), $page->viewData('students')->total());
        $this->get('/students?course_id=999999')->assertSessionHasErrors('course_id');
    }

    public function test_selection_controls_only_for_transcript_printers(): void
    {
        $this->actingAs($this->admin)->get('/students')->assertOk()
            ->assertSee('id="checkPage"', false)->assertSee('Print Selected Transcripts')->assertSee('Print Transcripts by Course');

        $teacher = User::where('email', 'teacher@example.com')->firstOrFail();
        $this->actingAs($teacher)->get('/students')->assertOk()
            ->assertDontSee('id="checkPage"', false)->assertDontSee('Print Selected Transcripts');
    }

    // ---------- Single transcript ----------

    public function test_single_transcript_shows_all_years_with_existing_grading_rule(): void
    {
        $h = $this->studentWithHistory();
        // With no grade-point scale / credits configured the transcript must say so instead of inventing a GPA.
        config(['academic.grade_points' => [], 'academic.credits.default' => null]);
        $before = $this->snapshot();

        $page = $this->actingAs($this->admin)->get(route('students.transcript', $h['student']))->assertOk();
        $page->assertSee(asset('backend/dist/img/spilogo.png'), false)
            ->assertSee('ACADEMIC TRANSCRIPT')->assertSee('ប្រតិបត្តិពិន្ទុ')
            ->assertSee('Saint Paul Institute', false)
            ->assertSee($h['student']->student_code)
            ->assertSeeInOrder([$h['y1']->year_name, $h['c1']->course_code, $h['y2']->year_name, $h['c2']->course_code]);

        $html = $page->getContent();
        $this->assertSame(1, substr_count($html, 'class="t-sheet"'));
        $this->assertMatchesRegularExpression('/'.preg_quote($h['c1']->course_code, '/').'.*?>90<.*?>A</s', $html); // 90 -> A
        $this->assertStringContainsString('>IP<', $html); // year 2 still in progress
        $this->assertStringContainsString('grade-point scale and course credit hours have not been configured', $html);

        $this->assertSame($before, $this->snapshot(), 'Printing must not change any academic record.');
    }

    public function test_gpa_is_calculated_only_from_the_configured_scale(): void
    {
        $h = $this->studentWithHistory();
        config(['academic.grade_points' => ['A' => 4.0, 'B' => 3.0, 'C' => 2.0, 'D' => 1.0, 'F' => 0.0], 'academic.credits.default' => 3]);

        $this->actingAs($this->admin)->get(route('students.transcript', $h['student']))->assertOk()
            ->assertSee('4.00')                     // A = 4.0 -> semester GPA and CGPA
            ->assertDontSee('have not been configured');
    }

    public function test_printing_requires_permission_and_full_access(): void
    {
        $student = Student::firstOrFail();
        $teacher = User::where('email', 'teacher@example.com')->firstOrFail();
        $support = User::factory()->create();
        $support->roles()->sync([Role::where('slug', 'support')->value('id')]);

        foreach ([$teacher, $support] as $u) {
            $this->actingAs($u)->get(route('students.transcript', $student))->assertForbidden();
            $this->post(route('students.transcripts'), ['student_ids' => [$student->student_id]])->assertForbidden();
        }
        $this->actingAs($this->admin)->get(route('students.show', $student))->assertOk()->assertSee(route('students.transcript', $student), false);
        $this->actingAs($teacher)->get('/students/'.Enrollment::first()->student_id)->assertDontSee('Print Transcript');
    }

    // ---------- Bulk ----------

    public function test_bulk_prints_each_selected_student_on_its_own_page(): void
    {
        $ids = Student::orderBy('student_id')->take(3)->pluck('student_id')->all();
        $before = $this->snapshot();

        $html = $this->actingAs($this->admin)
            ->post(route('students.transcripts'), ['student_ids' => [...$ids, $ids[0]]]) // duplicate id is merged
            ->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'class="t-sheet"'));
        foreach (Student::whereIn('student_id', $ids)->get() as $s) {
            $this->assertStringContainsString($s->student_code, $html);
        }
        $this->assertStringContainsString('.t-sheet + .t-sheet { break-before: page', $html); // new A4 page per student
        $this->assertStringContainsString('size: A4 portrait', $html);
        $this->assertSame($before, $this->snapshot());
    }

    public function test_print_all_students_of_a_course_with_course_highlighted(): void
    {
        $course = Course::whereHas('enrollments')->firstOrFail();
        $count = Enrollment::where('course_id', $course->course_id)->distinct()->count('student_id');

        $html = $this->actingAs($this->admin)
            ->get(route('students.transcripts', ['all' => 1, 'course_id' => $course->course_id]))
            ->assertOk()->getContent();

        $this->assertSame($count, substr_count($html, 'class="t-sheet"'));
        $this->assertSame($count, substr_count($html, 'class="t-focus-row"'));
        $this->assertStringContainsString('class="is-focus"', $html);
    }

    public function test_bulk_validates_selection_and_limit(): void
    {
        $this->actingAs($this->admin)->post(route('students.transcripts'), [])->assertSessionHasErrors('student_ids');
        $this->post(route('students.transcripts'), ['student_ids' => [999999]])->assertSessionHasErrors('student_ids.0');

        config(['academic.bulk_print_limit' => 2]);
        $this->post(route('students.transcripts'), ['student_ids' => Student::take(3)->pluck('student_id')->all()])->assertSessionHasErrors('student_ids');
        $this->get(route('students.transcripts', ['all' => 1]))->assertStatus(422);
    }
}
