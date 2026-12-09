<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The web admin profile page: name / email, password, photo, signed-in devices. */
class WebProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->user = User::factory()->create(['password' => Hash::make('secret123'), 'email' => 'me@example.com']);
        $this->user->roles()->sync([Role::where('slug', 'instructor')->firstOrFail()->id]);
    }

    private function profile(array $overrides = []): array
    {
        return $overrides + [
            'first_name' => 'សុវណ្ណ',
            'first_name_latin' => 'Sovann',
            'email' => 'me@example.com',
        ];
    }

    public function test_profile_page_opens_with_all_tabs(): void
    {
        $this->actingAs($this->user)->get('/profile')
            ->assertOk()
            ->assertSee('tab-security', false)
            ->assertSee('tab-permissions', false);
    }

    public function test_name_can_change_without_a_password(): void
    {
        $this->actingAs($this->user)->put('/profile', $this->profile(['last_name' => 'សុខ']))
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->assertSame('សុខ', $this->user->fresh()->last_name);
    }

    public function test_changing_email_needs_the_current_password(): void
    {
        $this->actingAs($this->user)->put('/profile', $this->profile(['email' => 'new@example.com']))
            ->assertSessionHasErrorsIn('profile', 'current_password');
        $this->assertSame('me@example.com', $this->user->fresh()->email);

        $this->actingAs($this->user)->put('/profile', $this->profile(['email' => 'new@example.com', 'current_password' => 'wrong']))
            ->assertSessionHasErrorsIn('profile', 'current_password');

        $this->actingAs($this->user)->put('/profile', $this->profile(['email' => 'new@example.com', 'current_password' => 'secret123']))
            ->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $this->user->fresh()->email);
    }

    public function test_password_change_needs_the_current_password_and_signs_out_the_app(): void
    {
        $this->user->createToken('mobile');

        $this->actingAs($this->user)->put('/profile/password', [
            'current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrorsIn('password', 'current_password');
        $this->assertTrue(Hash::check('secret123', $this->user->fresh()->password));

        $this->actingAs($this->user)->put('/profile/password', [
            'current_password' => 'secret123', 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('newpass123', $this->user->fresh()->password));
        $this->assertSame(0, $this->user->tokens()->count());
    }

    public function test_weak_passwords_are_refused(): void
    {
        $this->actingAs($this->user)->put('/profile/password', [
            'current_password' => 'secret123', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh',
        ])->assertSessionHasErrorsIn('password', 'password');
    }

    public function test_signing_out_other_devices_needs_the_password(): void
    {
        $this->user->createToken('mobile');

        $this->actingAs($this->user)->delete('/profile/sessions', ['password' => 'wrong'])
            ->assertSessionHasErrorsIn('sessions', 'password');
        $this->assertSame(1, $this->user->tokens()->count());

        $this->actingAs($this->user)->delete('/profile/sessions', ['password' => 'secret123'])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $this->user->tokens()->count());
    }

    public function test_non_images_are_refused_as_profile_photos(): void
    {
        $file = \Illuminate\Http\UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf');

        $this->actingAs($this->user)->post('/profile/avatar', ['avatar' => $file])
            ->assertSessionHasErrorsIn('avatar', 'avatar');
        $this->assertNull($this->user->fresh()->avatar_path);
    }
}
