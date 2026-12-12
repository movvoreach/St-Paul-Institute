<?php

namespace App\Providers;

use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Enrollment;
use App\Models\Student;
use App\Policies\ContentLessonPolicy;
use App\Policies\CoursePolicy;
use App\Policies\CourseModulePolicy;
use App\Policies\EnrollmentPolicy;
use App\Policies\StudentPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Own bucket, so password-reset requests don't share the register limit (5/min per IP + email).
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(5)->by('pw-reset|'.$request->ip().'|'.strtolower((string) $request->input('email'))));

        // Password-reset emails link to the web portal's reset page, in Khmer and English.
        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim(config('app.frontend_url', 'http://localhost:5173'), '/')
            .'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset()));
        ResetPassword::toMailUsing(function ($user, string $token) {
            $url = rtrim(config('app.frontend_url', 'http://localhost:5173'), '/')
                .'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset());
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('កំណត់ពាក្យសម្ងាត់ឡើងវិញ | Reset your password – St. Paul Institute')
                ->greeting('សួស្តី '.($user->name ?? '').' / Hello,')
                ->line('យើងបានទទួលសំណើកំណត់ពាក្យសម្ងាត់សម្រាប់គណនីរបស់អ្នក។ ចុចប៊ូតុងខាងក្រោមដើម្បីកំណត់ពាក្យសម្ងាត់ថ្មី។')
                ->line('We received a request to reset the password for your account. Click the button below to choose a new one.')
                ->action('កំណត់ពាក្យសម្ងាត់ (Reset password)', $url)
                ->line("តំណនេះនឹងផុតកំណត់ក្នុងរយៈពេល {$minutes} នាទី។ This link expires in {$minutes} minutes.")
                ->line('ប្រសិនបើអ្នកមិនបានស្នើសុំទេ សូមមិនអើពើអ៊ីមែលនេះ។ If you did not ask for this, you can ignore this email; your password will not change.')
                ->salutation('St. Paul Institute');
        });

        // An API token stops working as soon as its account is archived or not yet approved.
        Sanctum::authenticateAccessTokensUsing(
            fn ($accessToken, bool $isValid) => $isValid && ($accessToken->tokenable?->isActiveAccount() ?? false)
        );

        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(CourseModule::class, CourseModulePolicy::class);
        Gate::policy(ContentLesson::class, ContentLessonPolicy::class);
        Gate::policy(Enrollment::class, EnrollmentPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(\App\Models\DiscussionPost::class, \App\Policies\DiscussionPostPolicy::class);
        Gate::policy(\App\Models\DiscussionComment::class, \App\Policies\DiscussionCommentPolicy::class);
        Gate::policy(\App\Models\Event::class, \App\Policies\AcademicEventPolicy::class);

        // @perm('users.view', 'users.create') … @endperm — true if the user has ANY of them.
        // The permission list is loaded once per request (not one query per check).
        Blade::if('perm', function (string ...$permissions) {
            $user = auth()->user();
            if (! $user) {
                return false;
            }
            $set = request()->attributes->get('user_permission_set');
            if ($set === null) {
                $set = $user->permissions();
                request()->attributes->set('user_permission_set', $set);
            }

            return (bool) array_intersect($permissions, $set);
        });

        Gate::before(function ($user, string $ability, ?array $arguments = null) {
            if (! str_contains($ability, '.') || ! empty($arguments)) {
                return null;
            }

            return $user->hasPermission($ability) ?: null;
        });
    }
}
