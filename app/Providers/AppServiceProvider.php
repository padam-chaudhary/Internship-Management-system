<?php

namespace App\Providers;

use App\Models\Document;
use App\Models\Evaluation;
use App\Models\Internship;
use App\Models\Report;
use App\Models\StudentDocument;
use App\Policies\DocumentPolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\InternshipPolicy;
use App\Policies\WeeklyReportPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::defaultView('pagination::tailwind');

        // docs/security.md §5 — HTTPS only in production.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Object-level authorization (docs/security.md §2).
        Gate::policy(Internship::class, InternshipPolicy::class);
        Gate::policy(Report::class, WeeklyReportPolicy::class);   // docs: weekly_reports
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(StudentDocument::class, DocumentPolicy::class); // powers the downloadAttachment ability
        Gate::policy(Evaluation::class, EvaluationPolicy::class);

        // docs/security.md §6 — throttles. `api` = 60/min, `login` = 5/min.
        // docs/security.md §6 / error-handling.md §12: policy denials are logged to the auth channel.
        Gate::after(function ($user, string $ability, $result, array $arguments) {
            if ($result === false && $user !== null) {
                $subject = $arguments[0] ?? null;
                \Illuminate\Support\Facades\Log::channel('auth')->warning('Authorization denied', [
                    'user_id' => $user->id,
                    'ability' => $ability,
                    'subject' => is_object($subject)
                        ? get_class($subject) . '#' . ($subject->id ?? '-')
                        : (is_string($subject) ? $subject : null),
                ]);
            }
        });

        RateLimiter::for('api', fn(Request $request) =>
            Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('login', fn(Request $request) =>
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')) . '|' . $request->ip()));
    }
}