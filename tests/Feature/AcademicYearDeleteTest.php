<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** An academic year that holds study data cannot be deleted. */
class AcademicYearDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function year(string $name = '2040-2041'): AcademicYear
    {
        return AcademicYear::create(['year_name' => $name, 'start_date' => '2040-10-01', 'end_date' => '2041-07-31', 'is_active' => false]);
    }

    public function test_unused_year_can_be_deleted(): void
    {
        $year = $this->year();
        $this->actingAs($this->admin)->get('/academic-years')->assertOk()->assertDontSee('មិនអាចលុប 2040-2041');
        $this->delete(route('academic-years.destroy', $year))->assertSessionHasNoErrors();
        $this->assertModelMissing($year);
    }

    public function test_year_with_a_semester_is_locked(): void
    {
        $year = $this->year();
        $semester = Semester::create(['academic_year_id' => $year->academic_year_id, 'semester_name' => 'Semester 1', 'start_date' => '2040-10-01', 'end_date' => '2041-02-28']);

        $this->actingAs($this->admin)->get('/academic-years')->assertOk()->assertSee('មិនអាចលុប 2040-2041');
        $this->from('/academic-years')->delete(route('academic-years.destroy', $year))
            ->assertRedirect('/academic-years')->assertSessionHasErrors('academic_year');
        $this->assertModelExists($year);
        $this->assertModelExists($semester);
    }

    public function test_year_with_an_enrollment_or_admitted_student_is_locked(): void
    {
        $student = Student::firstOrFail();

        $enrolled = $this->year();
        Enrollment::create(['student_id' => $student->student_id, 'course_id' => Course::create(['course_category_id' => 1, 'course_name' => 'Delete test', 'course_code' => 'DEL-1'])->course_id,
            'enrollment_date' => '2040-10-01', 'status' => 'studying', 'academic_year_id' => $enrolled->academic_year_id]);
        $admitted = $this->year('2041-2042');
        $student->forceFill(['admission_year_id' => $admitted->academic_year_id])->save();

        foreach ([$enrolled, $admitted] as $year) {
            $this->actingAs($this->admin)->delete(route('academic-years.destroy', $year))->assertSessionHasErrors('academic_year');
            $this->assertModelExists($year);
        }
    }

    public function test_api_refuses_too(): void
    {
        $year = $this->year();
        Semester::create(['academic_year_id' => $year->academic_year_id, 'semester_name' => 'Semester 1', 'start_date' => '2040-10-01', 'end_date' => '2041-02-28']);

        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/academic-years/{$year->academic_year_id}")
            ->assertUnprocessable()->assertJsonValidationErrors('academic_year');
        $this->assertModelExists($year);
    }
}
