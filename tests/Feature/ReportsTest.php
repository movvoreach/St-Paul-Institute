<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reports: preview, Excel / CSV / print exports, permissions and course scope. */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->teacher = User::where('email', 'teacher@example.com')->firstOrFail();
    }

    public function test_admin_previews_every_report(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('reports.index'))->assertOk()->assertSee('Students')->assertSee('Attendance');
        foreach (['students', 'enrollments', 'attendance'] as $type) {
            $this->get(route('reports.show', $type))->assertOk();
        }
        $this->get(route('reports.show', 'grades'))->assertOk()->assertSee('Choose a course');
        $this->get(route('reports.show', ['type' => 'grades', 'course_id' => Course::value('course_id')]))->assertOk()->assertSee('Overall %');
        $this->get('/reports/nope')->assertNotFound();
    }

    public function test_excel_export_is_a_real_xlsx_and_is_audited(): void
    {
        $student = Student::create(['student_code' => 'STU-X1', 'first_name' => 'សុខា', 'first_name_latin' => 'Sokha', 'status' => 'active']);

        $res = $this->actingAs($this->admin)->get(route('reports.export', ['type' => 'students', 'format' => 'xlsx']));
        $res->assertOk()->assertDownload();
        $path = $res->baseResponse->getFile()->getPathname();
        $this->assertSame('PK', file_get_contents($path, false, null, 0, 2));

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertNotFalse(simplexml_load_string($sheet), 'Worksheet XML must be well-formed.');
        $this->assertStringContainsString('STU-X1', $sheet);
        $this->assertStringContainsString('សុខា', $sheet);
        $this->assertTrue(AuditLog::where('action', 'report.exported')->exists());
    }

    public function test_csv_has_bom_header_and_neutralises_formulas(): void
    {
        Student::create(['student_code' => 'STU-X2', 'first_name' => '=HYPERLINK("x")', 'status' => 'active']);

        $res = $this->actingAs($this->admin)->get(route('reports.export', ['type' => 'students', 'format' => 'csv']));
        $res->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF\"Student ID\",", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_print_view_renders_for_pdf(): void
    {
        $this->actingAs($this->admin)->get(route('reports.print', 'enrollments'))->assertOk()->assertSee('window.print', false)->assertSee('Enrollments report');
    }

    public function test_teacher_can_view_but_not_export_and_only_own_courses(): void
    {
        $this->actingAs($this->teacher);
        $this->get(route('reports.show', 'enrollments'))->assertOk();
        $this->get(route('reports.export', ['type' => 'enrollments', 'format' => 'xlsx']))->assertForbidden();
        $this->get(route('reports.print', 'enrollments'))->assertForbidden();

        // A course the teacher does not manage.
        $other = Course::create(['course_code' => 'OTH-101', 'course_name' => 'Other course', 'course_category_id' => Course::value('course_category_id')]);
        $this->get(route('reports.show', ['type' => 'grades', 'course_id' => $other->course_id]))->assertForbidden();
    }

    public function test_students_report_hides_personal_details_from_scoped_staff(): void
    {
        $this->actingAs($this->admin)->get(route('reports.show', 'students'))->assertSee('Phone');
        $this->actingAs($this->teacher)->get(route('reports.show', 'students'))->assertOk()->assertDontSee('Date of birth');
    }

    public function test_enrollment_report_flags_missing_terms(): void
    {
        $s = Student::create(['student_code' => 'STU-X3', 'first_name' => 'ក', 'status' => 'active']);
        Enrollment::create(['student_id' => $s->student_id, 'course_id' => Course::value('course_id'), 'enrollment_date' => now()->toDateString(), 'status' => 'studying']);

        $this->actingAs($this->admin)->get(route('reports.show', ['type' => 'enrollments', 'status' => 'needs_review']))
            ->assertOk()->assertSee('STU-X3')->assertSee('needs review');
    }
}
