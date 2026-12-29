<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentSiteLanguageTest extends TestCase
{
    use RefreshDatabase;

    private function loginMessage(?string $language): string
    {
        $user = User::factory()->create(['password' => bcrypt('password'), 'account_status' => User::ACCOUNT_PENDING]);

        return $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'], array_filter(['Accept-Language' => $language]))
            ->assertForbidden()->json('message');
    }

    public function test_the_api_answers_in_the_language_picked_on_the_student_site(): void
    {
        $this->assertDoesNotMatchRegularExpression('/\p{Khmer}/u', $this->loginMessage('en'));
        $this->assertMatchesRegularExpression('/\p{Khmer}/u', $this->loginMessage('km'));
    }

    public function test_a_browser_language_list_or_unknown_language_keeps_the_default(): void
    {
        config(['app.locale' => 'km']);
        app()->setLocale('km');

        $this->assertMatchesRegularExpression('/\p{Khmer}/u', $this->loginMessage('en-US,en;q=0.9'));
        $this->assertMatchesRegularExpression('/\p{Khmer}/u', $this->loginMessage('../en'));
    }
}
