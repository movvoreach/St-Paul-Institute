<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Teacher create / edit in the web admin, including the optional login account. */
class TeacherFormTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->roles()->sync([Role::where('slug', 'admin')->firstOrFail()->id]);
    }

    private function teacher(array $overrides = []): array
    {
        return $overrides + [
            'first_name' => 'សុវណ្ណ',
            'last_name' => 'សុខ',
            'first_name_latin' => 'Sovann',
            'last_name_latin' => 'Sok',
            'gender' => 'Male',
            'phone' => '012 345 678',
            'status' => 'active',
        ];
    }

    public function test_pages_open(): void
    {
        $this->actingAs($this->admin)->get('/teachers/create')->assertOk()->assertSee('create_account', false);
        $teacher = Teacher::firstOrFail();
        $this->actingAs($this->admin)->get("/teachers/{$teacher->teacher_id}/edit")->assertOk()->assertSee('មានគណនីរួចហើយ');
    }

    public function test_teacher_can_be_created_without_a_login(): void
    {
        $this->actingAs($this->admin)->post('/teachers', $this->teacher(['create_account' => '0']))
            ->assertSessionHasNoErrors()->assertRedirect('/teachers');

        $this->assertDatabaseHas('teachers', ['first_name_latin' => 'Sovann', 'email' => null]);
    }

    public function test_teacher_and_login_are_created_together(): void
    {
        $this->actingAs($this->admin)->post('/teachers', $this->teacher([
            'email' => 'New.Teacher@Example.com', 'create_account' => '1', 'password' => 'teach1234',
        ]))->assertSessionHasNoErrors();

        $user = User::where('email', 'new.teacher@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('teach1234', $user->password));
        $this->assertTrue($user->hasRole('instructor'));
        $this->assertDatabaseHas('teachers', ['email' => 'new.teacher@example.com']);

        // The new teacher can sign in to the web admin straight away.
        auth()->logout();
        $this->post('/login', ['email' => 'new.teacher@example.com', 'password' => 'teach1234'])->assertRedirect('/dashboard');
    }

    public function test_login_needs_email_password_and_an_unused_email(): void
    {
        $before = Teacher::count();

        $this->actingAs($this->admin)->post('/teachers', $this->teacher(['create_account' => '1']))
            ->assertSessionHasErrors(['email', 'password']);

        $this->actingAs($this->admin)->post('/teachers', $this->teacher([
            'create_account' => '1', 'email' => 'admin@example.com', 'password' => 'teach1234',
        ]))->assertSessionHasErrors('email');

        $this->assertSame($before, Teacher::count());
    }

    public function test_bad_values_are_refused(): void
    {
        $this->actingAs($this->admin)->post('/teachers', $this->teacher([
            'gender' => 'Robot', 'status' => 'retired', 'phone' => 'call me', 'first_name_latin' => 'សុវណ្ណ',
            'hire_date' => now()->addYear()->toDateString(),
        ]))->assertSessionHasErrors(['gender', 'status', 'phone', 'first_name_latin', 'hire_date']);
    }

    public function test_changing_a_teachers_email_moves_their_login_too(): void
    {
        $teacher = Teacher::whereIn('email', User::pluck('email'))->firstOrFail();
        $user = User::where('email', $teacher->email)->firstOrFail();

        $this->actingAs($this->admin)->put("/teachers/{$teacher->teacher_id}", $this->teacher(['email' => 'moved@example.com']))
            ->assertSessionHasNoErrors();

        $this->assertSame('moved@example.com', $user->fresh()->email);
        $this->assertSame('Sovann', $user->fresh()->first_name_latin);
    }
}
