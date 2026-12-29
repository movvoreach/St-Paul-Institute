<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_khmer_is_the_default_language(): void
    {
        $this->get('/login')->assertOk()->assertSee('<html lang="km">', false)->assertSee('ចូលប្រព័ន្ធ');
    }

    public function test_switching_to_english_is_remembered_and_can_be_switched_back(): void
    {
        $this->from('/login')->post('/language', ['locale' => 'en'])
            ->assertRedirect('/login')->assertCookie(SetLocale::COOKIE, 'en');

        $this->withCookie(SetLocale::COOKIE, 'en')->get('/login')
            ->assertSee('<html lang="en">', false)->assertSee('Sign in')->assertDontSee('ចូលប្រព័ន្ធ');

        $this->from('/login')->post('/language', ['locale' => 'km'])->assertCookie(SetLocale::COOKIE, 'km');
        $this->withCookie(SetLocale::COOKIE, 'km')->get('/login')->assertSee('ចូលប្រព័ន្ធ');
    }

    public function test_unknown_languages_are_rejected_and_ignored(): void
    {
        $this->from('/login')->post('/language', ['locale' => 'fr'])
            ->assertSessionHasErrors('locale')->assertCookieMissing(SetLocale::COOKIE);

        $this->withCookie(SetLocale::COOKIE, '../en')->get('/login')->assertOk()->assertSee('<html lang="km">', false);
    }

    /** Khmer text wrapped in __() without an English entry would silently stay Khmer in English mode. */
    public function test_every_khmer_string_in_the_views_and_app_has_an_english_translation(): void
    {
        $english = json_decode(file_get_contents(lang_path('en.json')), true, flags: JSON_THROW_ON_ERROR);
        $missing = [];

        foreach ([resource_path('views'), app_path()] as $folder) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/u", file_get_contents($file->getPathname()), $matches);
                foreach ($matches[1] as $key) {
                    $key = str_replace(["\\'", '\\\\'], ["'", '\\'], $key);
                    if (preg_match('/\p{Khmer}/u', $key) && ! isset($english[$key])) {
                        $missing[] = $file->getFilename().': '.$key;
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)));
    }
}
