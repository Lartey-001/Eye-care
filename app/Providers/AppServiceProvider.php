<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SiteSettings;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SiteSettings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->applySiteSettings();
        $this->configureModels();
        $this->configurePasswordPolicy();
        $this->configureRateLimiting();
        $this->recordLastLogin();
        $this->registerBladeDirectives();
    }

    /**
     * @mdtext($value) prints text typed by members of the public inside Markdown emails: HTML and Markdown
     * are both escaped, so a name such as "[Click here](https://…)" cannot become a link in our emails.
     */
    private function registerBladeDirectives(): void
    {
        Blade::directive('mdtext', fn (string $expression) => "<?php echo e(\\App\\Services\\EmailTemplates::escapeMarkdown((string) ({$expression}))); ?>");
    }

    /**
     * Administrator-managed settings override config('eyecare.*'). Queue workers run for a long time,
     * so the latest settings are applied again before each job.
     */
    private function applySiteSettings(): void
    {
        $settings = $this->app->make(SiteSettings::class);
        $settings->apply();

        Queue::before(fn () => $settings->apply());
    }

    /**
     * Limits for public forms (client review document §4.2, §7).
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinutes(10, 5)->by('contact:'.$request->ip()),
            Limit::perDay(30)->by('contact-day:'.$request->ip()),
        ]);

        RateLimiter::for('booking', fn (Request $request) => [
            Limit::perMinutes(10, config('eyecare.booking.rate_limit.per_ten_minutes'))->by('booking:'.$request->ip()),
            Limit::perDay(config('eyecare.booking.rate_limit.per_day'))->by('booking-day:'.$request->ip()),
        ]);

        RateLimiter::for('booking-verify', fn (Request $request) => Limit::perMinute(10)->by('booking-verify:'.$request->ip()));

        // New confirmation links: limited per visitor and per request, so nobody can flood an inbox.
        RateLimiter::for('booking-resend', fn (Request $request) => [
            Limit::perHour(5)->by('booking-resend:'.$request->ip()),
            Limit::perDay(5)->by('booking-resend-ref:'.mb_strtoupper(trim((string) $request->input('reference')))),
        ]);

        // Reference + email lookups: limited per IP so references cannot be guessed at scale.
        RateLimiter::for('tracking', fn (Request $request) => [
            Limit::perMinute(10)->by('tracking:'.$request->ip()),
            Limit::perDay(100)->by('tracking-day:'.$request->ip()),
        ]);
    }

    /**
     * Outside production, fail loudly on lazy loading (N+1 queries), unknown attributes
     * and silently discarded mass-assignment, so these bugs are caught during development.
     */
    private function configureModels(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }

    /**
     * The single place that defines what counts as an acceptable password.
     *
     * Used wherever validation rules call Password::default() (registration,
     * password reset, password change, admin creation). Development default pending client input (Q-10).
     */
    private function configurePasswordPolicy(): void
    {
        Password::defaults(fn () => Password::min(10)->letters()->numbers());
    }

    private function recordLastLogin(): void
    {
        Event::listen(function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });
    }
}
