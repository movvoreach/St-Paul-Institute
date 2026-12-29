<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** RBAC: Super Admin / Admin / Teacher boundaries, checked on the server (not just the menu). */
class RoleAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Course $myCourse;

    private Course $otherCourse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        foreach (Teacher::all() as $t) {
            $user = User::where('email', $t->email)->first();
            $mine = DB::table('course_teacher')->where('teacher_id', $t->teacher_id)->pluck('course_id');
            if (! $user || ! $user->hasRole('instructor') || $mine->isEmpty()) {
                continue;
            }
            $mine = $mine->merge(DB::table('homeworks')->where('created_by', $user->id)->pluck('course_id'))
                ->merge(DB::table('quizzes')->where('created_by', $user->id)->pluck('course_id'));
            $other = Course::whereNotIn('course_id', $mine)->first();
            if ($other) {
                $this->teacher = $user;
                $this->myCourse = Course::findOrFail($mine->first());
                $this->otherCourse = $other;

                return;
            }
        }
        $this->markTestSkipped('Seed has no teacher with someone else\'s course.');
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $user->roles()->sync([Role::where('slug', $slug)->firstOrFail()->id]);

        return $user;
    }

    private function superAdmin(): User
    {
        return User::whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    // ---------- Roles & permissions ----------

    public function test_only_super_admin_manages_roles_permissions_and_settings(): void
    {
        $admin = $this->userWithRole('admin');
        $this->assertFalse($admin->hasPermission('roles.update'));
        $this->assertFalse($admin->hasPermission('permissions.assign'));
        $this->assertFalse($admin->hasPermission('settings.view'));

        $this->actingAs($admin)->get('/settings')->assertForbidden();
        $this->get('/admin/roles/create')->assertForbidden();
        $this->get('/admin/roles')->assertOk(); // read-only view is fine
        $this->get('/academic-years')->assertOk(); // academic operations stay with Admin

        $this->actingAs($this->superAdmin())->get('/settings')->assertOk();
        $this->get('/admin/roles/create')->assertOk();
    }

    public function test_admin_cannot_promote_anyone_to_super_admin_or_touch_a_super_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $super = $this->superAdmin();
        $superRole = Role::where('slug', 'super-admin')->value('id');

        // Even if an admin is later given roles.update, the Super Admin role stays protected.
        Role::where('slug', 'admin')->first()->permissions()->attach(
            \App\Models\Permission::where('slug', 'roles.update')->value('id'));

        $this->actingAs($admin)->post("/admin/users/{$admin->id}/roles", ['roles' => [$superRole]])->assertForbidden();
        $this->assertFalse($admin->fresh()->hasRole('super-admin'));

        $this->get("/users/{$super->id}/edit")->assertForbidden();
        $this->put("/users/{$super->id}", ['name' => 'x', 'email' => 'hijack@example.com'])->assertForbidden();
        $this->delete("/users/{$super->id}")->assertForbidden();
        $this->assertNotSame('hijack@example.com', $super->fresh()->email);

        Sanctum::actingAs($admin);
        $this->postJson("/api/users/{$admin->id}/roles", ['roles' => [$superRole]])->assertForbidden();
        $this->deleteJson("/api/users/{$super->id}/roles/{$superRole}")->assertForbidden();
        $this->deleteJson("/api/users/{$super->id}")->assertForbidden();
    }

    // ---------- Teacher boundaries ----------

    public function test_teacher_cannot_reach_admin_areas(): void
    {
        $this->actingAs($this->teacher);
        foreach (['/settings', '/admin/roles', '/admin/permissions', '/users', '/teachers', '/teachers/create', '/academic-years', '/faculties'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/attendances')->assertOk();
        $this->get('/enrollments')->assertOk();

        Sanctum::actingAs($this->teacher);
        $this->getJson('/api/roles')->assertForbidden();
        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/teachers', [])->assertForbidden();
    }

    public function test_teacher_views_their_enrollments_but_cannot_change_official_enrollment(): void
    {
        $student = Student::whereNotIn('student_id', Enrollment::where('course_id', $this->myCourse->course_id)->pluck('student_id'))->firstOrFail();
        $data = ['student_id' => $student->student_id, 'enrollment_date' => now()->toDateString(), 'status' => 'studying'];

        $this->actingAs($this->teacher);
        $this->post('/enrollments', $data + ['course_id' => $this->myCourse->course_id])->assertForbidden();
        $this->post('/enrollments', $data + ['course_id' => $this->otherCourse->course_id])->assertForbidden();
        $this->post('/enrollments/class', ['department_id' => 1, 'year_level' => 1, 'course_id' => $this->myCourse->course_id, 'enrollment_date' => now()->toDateString()])->assertForbidden();
        $this->assertFalse(Enrollment::where('course_id', $this->myCourse->course_id)->where('student_id', $student->student_id)->exists());

        // The enrollment list shows only their courses, with no create buttons.
        $this->get('/enrollments')->assertOk()
            ->assertDontSee('('.$this->otherCourse->course_code.')')
            ->assertDontSee('data-target="#classModal"', false);

        $mine = Enrollment::where('course_id', $this->myCourse->course_id)->first();
        if ($mine) {
            $this->delete("/enrollments/{$mine->enrollment_id}")->assertForbidden();
        }
    }

    public function test_admin_enrolls_a_whole_class_without_duplicates(): void
    {
        $department = DB::table('departments')->value('department_id');
        // Nobody else is in year 5 of this department, so the group is exactly these students.
        Student::where('department_id', $department)->where('year_level', 5)->update(['year_level' => 4]);
        $make = fn (string $code, array $extra = []) => Student::create($extra + ['student_code' => $code, 'first_name' => $code,
            'status' => 'active', 'department_id' => $department, 'year_level' => 5])->student_id;
        $students = collect(['GRP-1', 'GRP-2', 'GRP-3'])->map(fn ($code) => $make($code));
        $outside = [$make('GRP-Y4', ['year_level' => 4]), $make('GRP-OFF', ['status' => 'inactive']), $make('GRP-ARC')];
        DB::table('students')->where('student_id', $outside[2])->update(['archived_at' => now()]);
        $payload = ['department_id' => $department, 'year_level' => 5, 'enrollment_date' => now()->toDateString()];

        $this->actingAs($this->userWithRole('admin'));
        $this->post('/enrollments/class', $payload + ['course_id' => $this->myCourse->course_id])->assertRedirect();

        foreach ($students as $id) {
            $this->assertTrue(Enrollment::where('course_id', $this->myCourse->course_id)->where('student_id', $id)->exists());
        }
        $this->assertFalse(Enrollment::whereIn('student_id', $outside)->exists());
        $this->get('/enrollments')->assertOk()->assertSee('data-target="#classModal"', false);
        // Running it again adds nobody twice.
        $this->post('/enrollments/class', $payload + ['course_id' => $this->myCourse->course_id]);
        $this->assertSame(1, Enrollment::where('course_id', $this->myCourse->course_id)->where('student_id', $students[0])->count());
        // An empty group is reported, not silently accepted.
        Student::whereIn('student_id', $students)->update(['year_level' => 4]);
        $this->post('/enrollments/class', $payload + ['course_id' => $this->myCourse->course_id])->assertSessionHasErrors('department_id');
    }

    // ---------- Course creation & approval ----------

    public function test_teacher_course_waits_for_admin_approval(): void
    {
        $category = CourseCategory::firstOrFail();

        $this->actingAs($this->teacher)->post('/courses', [
            'course_category_id' => $category->course_category_id,
            'course_name' => 'Teacher made course',
            'visibility' => 'public', // ignored: teachers cannot publish
            'teacher_id' => Teacher::where('email', '!=', $this->teacher->email)->value('teacher_id'), // ignored
        ])->assertRedirect();

        $course = Course::where('course_name', 'Teacher made course')->firstOrFail();
        $this->assertSame('private', $course->visibility);
        $teacherId = Teacher::where('email', $this->teacher->email)->value('teacher_id');
        $this->assertSame([$teacherId], DB::table('course_teacher')->where('course_id', $course->course_id)->pluck('teacher_id')->map(fn ($v) => (int) $v)->all());

        // The teacher manages it, but cannot publish it themselves.
        $this->get("/courses/{$course->course_id}/edit")->assertOk();
        $this->put("/courses/{$course->course_id}", [
            'course_category_id' => $category->course_category_id, 'course_name' => 'Renamed', 'visibility' => 'public',
        ])->assertRedirect();
        $this->assertSame('private', $course->fresh()->visibility);
        $this->assertSame('Renamed', $course->fresh()->course_name);
        $this->post("/courses/{$course->course_id}/approve")->assertForbidden();

        // Admin approves, then can hide it again.
        $this->actingAs($this->userWithRole('admin'));
        $this->post("/courses/{$course->course_id}/approve")->assertRedirect();
        $this->assertSame('public', $course->fresh()->visibility);
        $this->post("/courses/{$course->course_id}/reject", ['review_note' => 'Needs more lessons'])->assertRedirect();
        $this->assertSame('private', $course->fresh()->visibility);
    }

    public function test_teacher_cannot_change_another_teachers_course_through_the_api(): void
    {
        Sanctum::actingAs($this->teacher);
        $this->putJson("/api/courses/{$this->otherCourse->course_id}", [
            'course_category_id' => $this->otherCourse->course_category_id, 'course_name' => 'hijack',
        ])->assertForbidden();
        $this->assertNotSame('hijack', $this->otherCourse->fresh()->course_name);
    }

    public function test_admin_manages_all_courses_and_enrollments(): void
    {
        $admin = $this->userWithRole('admin');
        $student = Student::whereNotIn('student_id', Enrollment::where('course_id', $this->otherCourse->course_id)->pluck('student_id'))->firstOrFail();

        $this->actingAs($admin)->get('/enrollments')->assertOk()->assertSee($this->otherCourse->course_name);
        $this->post('/enrollments', ['student_id' => $student->student_id, 'course_id' => $this->otherCourse->course_id,
            'enrollment_date' => now()->toDateString(), 'status' => 'studying'])->assertRedirect();
        $enrollment = Enrollment::where('course_id', $this->otherCourse->course_id)->where('student_id', $student->student_id)->firstOrFail();
        $this->delete("/enrollments/{$enrollment->enrollment_id}")->assertRedirect();
        $this->assertNull(Enrollment::find($enrollment->enrollment_id));

        $this->get("/courses/{$this->otherCourse->course_id}/edit")->assertOk();
    }
}
