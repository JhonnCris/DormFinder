<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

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
        if (app()->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Anything that changes what a public search would show clears the search cache.
        foreach ([\App\Models\Listing::class, \App\Models\Review::class, \App\Models\ListingPhoto::class] as $model) {
            $model::saved(fn () => \App\Models\Listing::flushCache());
            $model::deleted(fn () => \App\Models\Listing::flushCache());
        }

        // The reset link opens our own page instead of a Laravel default route.
        ResetPassword::createUrlUsing(fn ($user, string $token) => url('/reset-password').'?'.http_build_query([
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]));
    }
}
