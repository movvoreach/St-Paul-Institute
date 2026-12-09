<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** "បន្ថែមនិស្សិត" in the web admin, including the optional student-portal login. */
class StudentFormTest extends TestCase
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

    private function student(array $overrides = []): array
    {
        return $overrides + [
            'first_name' => 'ដារ៉ា',
            'last_name' => 'ចាន់',
            'first_name_latin' => 'Dara',
            'last_name_latin' => 'Chan',
            'gender' => 'Female',
            'date_of_birth' => '2004-05-10',
            'phone' => '097 111 2222',
            'status' => 'active',
            'address' => 'ភូមិត្រពាំងរំចេក ឃុំអង្គតាសោម ស្រុកត្រាំកក់ ខេត្តតាកែវ',
        ];
    }

    public function test_pages_open_with_the_new_title(): void
    {
        $this->actingAs($this->admin)->get('/students/create')
            ->assertOk()->assertSee('បន្ថែមនិស្សិត')->assertDontSee('បង្កើតនិស្សិត')->assertSee('data-address-field', false);

        $student = Student::firstOrFail();
        $this->actingAs($this->admin)->get("/students/{$student->student_id}/edit")->assertOk()->assertSee('មានគណនីរួចហើយ');
    }

    public function test_student_can_be_added_without_a_login(): void
    {
        $this->actingAs($this->admin)->post('/students', $this->student(['create_account' => '0']))
            ->assertSessionHasNoErrors()->assertRedirect('/students');

        $this->assertDatabaseHas('students', ['first_name_latin' => 'Dara', 'email' => null]);
    }

    public function test_student_and_portal_login_are_created_together(): void
    {
        $this->actingAs($this->admin)->post('/students', $this->student([
            'email' => 'Dara.Chan@Example.com', 'create_account' => '1', 'password' => 'learn1234',
        ]))->assertSessionHasNoErrors();

        $user = User::where('email', 'dara.chan@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('learn1234', $user->password));
        $this->assertTrue($user->hasRole('student'));

        // The new student can sign in to the student website / app API.
        auth()->logout();
        $this->postJson('/api/login', ['email' => 'dara.chan@example.com', 'password' => 'learn1234'])
            ->assertOk()->assertJsonStructure(['token']);
    }

    public function test_bad_values_are_refused(): void
    {
        $before = Student::count();

        $this->actingAs($this->admin)->post('/students', $this->student([
            'gender' => 'X', 'date_of_birth' => now()->addDay()->toDateString(), 'phone' => 'abc',
            'create_account' => '1',
        ]))->assertSessionHasErrors(['gender', 'date_of_birth', 'phone', 'email', 'password']);

        $this->assertSame($before, Student::count());
    }

    public function test_changing_a_students_email_moves_their_login_too(): void
    {
        $student = Student::whereIn('email', User::pluck('email'))->firstOrFail();
        $user = User::where('email', $student->email)->firstOrFail();

        $this->actingAs($this->admin)->put("/students/{$student->student_id}", $this->student(['email' => 'moved.student@example.com']))
            ->assertSessionHasNoErrors();

        $this->assertSame('moved.student@example.com', $user->fresh()->email);
    }
}
