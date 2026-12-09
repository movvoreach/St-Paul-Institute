<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The web admin: staff only, every page checks its permission, the sidebar matches. */
class WebAdminPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $user->roles()->sync([Role::where('slug', $slug)->firstOrFail()->id]);

        return $user;
    }

    public function test_students_cannot_sign_in_to_the_web_admin(): void
    {
        $this->post('/login', ['email' => 'student@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // An already signed-in student session is refused too.
        $this->actingAs(User::where('email', 'student@example.com')->firstOrFail())
            ->get('/dashboard')->assertForbidden();
    }

    public function test_staff_can_sign_in(): void
    {
        $this->post('/login', ['email' => 'teacher@example.com', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_admin_sees_every_section(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $page = $this->actingAs($admin)->get('/teachers')->assertOk();

        foreach (['/users', '/students', '/enrollments', '/faculties', '/course-categories', '/admin/roles', '/admin/permissions'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['users.index', 'teachers.index', 'students.index', 'admin.roles.index', 'admin.permissions.index', 'faculties.index'] as $route) {
            $page->assertSee(route($route), false);
        }
        $page->assertSee(route('teachers.create'), false);
    }

    public function test_instructor_only_gets_teaching_pages(): void
    {
        $teacher = User::where('email', 'teacher@example.com')->firstOrFail();
        $this->actingAs($teacher);

        // Has students.view, but not create / users / roles / instructors / structure.
        $page = $this->get('/students')->assertOk();
        $this->get('/students/create')->assertForbidden();
        $this->post('/students', [])->assertForbidden();
        foreach (['/users', '/users/create', '/teachers', '/admin/roles', '/admin/permissions', '/faculties', '/academic-years', '/settings'] as $url) {
            $this->get($url)->assertForbidden();
        }
        // Teachers enroll students into their own courses (scoped in EnrollmentController).
        $this->get('/enrollments')->assertOk();

        // Sidebar and buttons follow the same rules.
        $page->assertSee(route('students.index'), false)
            ->assertDontSee(route('users.index'), false)
            ->assertDontSee(route('teachers.index'), false)
            ->assertDontSee(route('admin.roles.index'), false)
            ->assertDontSee(route('faculties.index'), false)
            ->assertDontSee(route('students.create'), false);
    }

    public function test_support_can_view_users_but_not_change_them(): void
    {
        $support = $this->userWithRole('support');
        $this->actingAs($support);

        $page = $this->get('/users')->assertOk();
        $this->get('/users/create')->assertForbidden();
        $page->assertDontSee(route('users.create'), false)
            ->assertDontSee(route('admin.roles.index'), false);

        $this->get('/students')->assertOk();
    }
}
