<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    public function test_every_role_can_upload_replace_and_remove_a_profile_photo(): void
    {
        foreach (['student', 'teacher', 'admin'] as $role) {
            $user = User::where('email', "{$role}@example.com")->firstOrFail();
            Sanctum::actingAs($user);

            $first = $this->post('/api/me/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 400, 400)], ['Accept' => 'application/json'])
                ->assertOk()->json('user.avatar_url');
            $this->assertNotNull($first, "$role should get an avatar url");
            $path = $user->fresh()->avatar_path;
            Storage::disk('public')->assertExists($path);

            // Replacing deletes the old file.
            $this->post('/api/me/avatar', ['avatar' => UploadedFile::fake()->image('new.png', 300, 300)], ['Accept' => 'application/json'])->assertOk();
            Storage::disk('public')->assertMissing($path);

            $this->getJson('/api/me')->assertOk()->assertJsonPath('user.role', fn ($r) => $r !== null);
            $this->deleteJson('/api/me/avatar')->assertOk()->assertJsonPath('user.avatar_url', null);
        }
    }

    public function test_avatar_must_be_an_image(): void
    {
        Sanctum::actingAs(User::where('email', 'student@example.com')->firstOrFail());
        $this->post('/api/me/avatar', ['avatar' => UploadedFile::fake()->create('virus.exe', 10)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('avatar');
    }

    public function test_user_can_edit_names_and_change_password(): void
    {
        $user = User::where('email', 'teacher@example.com')->firstOrFail();
        Sanctum::actingAs($user);

        $this->putJson('/api/me', ['first_name' => 'សុវណ្ណ', 'last_name' => 'សុខ', 'first_name_latin' => 'Sovann', 'last_name_latin' => 'Sok'])
            ->assertOk()->assertJsonPath('user.first_name_latin', 'Sovann');
        $this->assertSame('សុវណ្ណ សុខ (Sovann Sok)', $user->fresh()->name);

        $this->putJson('/api/me/password', ['current_password' => 'wrong', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson('/api/me/password', ['current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertOk();
        $this->assertTrue(Hash::check('newpassword1', $user->fresh()->password));
    }

    public function test_student_education_sections_are_private_and_saved_independently(): void
    {
        Sanctum::actingAs(User::where('email', 'student@example.com')->firstOrFail());
        $scores = ['gre' => '310', 'gmat' => null];
        $this->putJson('/api/me/education/tests', $scores)->assertOk();
        $this->putJson('/api/me/education/languages', ['native_language' => 'ខ្មែរ', 'other_languages' => 'English'])->assertOk();
        $this->putJson('/api/me/education/academics', ['year' => 'abc'])->assertJsonValidationErrors('year');
        $this->getJson('/api/me')->assertJsonPath('education.tests.gre', '310')
            ->assertJsonPath('education.languages.native_language', 'ខ្មែរ');

        Sanctum::actingAs(User::where('email', 'teacher@example.com')->firstOrFail());
        $this->getJson('/api/me')->assertJsonMissingPath('education.tests');
        $this->putJson('/api/me/education/tests', $scores)->assertForbidden();
    }

    public function test_guests_cannot_touch_profiles(): void
    {
        $this->postJson('/api/me/avatar')->assertUnauthorized();
        $this->putJson('/api/me', [])->assertUnauthorized();
    }

    public function test_logout_can_sign_out_every_device(): void
    {
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $phone = $user->createToken('phone')->plainTextToken;
        $laptop = $user->createToken('laptop')->plainTextToken;

        // Normal sign-out only ends this device's session.
        $this->withToken($phone)->postJson('/api/logout')->assertOk();
        $this->assertSame(1, $user->tokens()->count());

        // "All devices" ends every session.
        $user->createToken('tablet');
        $this->app['auth']->forgetGuards();
        $this->withToken($laptop)->postJson('/api/logout', ['all' => true])->assertOk()->assertJsonPath('message', 'Logged out on all devices');
        $this->assertSame(0, $user->tokens()->count());
    }
}
