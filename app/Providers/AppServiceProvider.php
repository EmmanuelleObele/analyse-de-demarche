<?php

namespace App\Providers;

use App\ExpertSystem\Contracts\CategorySimilarityMatcher;
use App\ExpertSystem\WeightedFeatureMatcher;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CategorySimilarityMatcher::class, WeightedFeatureMatcher::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('admin-login', function (Request $request): Limit {
            return Limit::perMinute(5)->by(Str::transliterate(
                Str::lower($request->string('email')).'|'.$request->ip(),
            ));
        });

        Gate::define('manage-knowledge-base', function (User $user): bool {
            return $user->email_verified_at !== null
                && in_array($user->email, config('app.knowledge_admin_emails', []), true);
        });
    }
}
