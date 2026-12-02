<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        foreach (\App\Services\EditorialRegistry::modules() as $spec) {
            $spec['model']::observe(\App\Observers\EditorialNotificationObserver::class);
        }
        \App\Models\ContactMessage::observe(\App\Observers\InboxNotificationObserver::class);
        \App\Models\ParticipationRequest::observe(\App\Observers\InboxNotificationObserver::class);
        Gate::define('manage-site', fn (User $user) => $user->is_admin);
        Gate::define('write-community', fn (User $user) => ! $user->is_admin);
        RateLimiter::for('community-login', fn (Request $request) => [
            Limit::perMinute(20)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('login:'.hash('sha256', strtolower($request->string('email')->toString()).'|'.$request->ip())),
        ]);
        RateLimiter::for('community-writing', fn (Request $request) => Limit::perMinute(20)->by($request->user()->id));
        RateLimiter::for('community-autosave', fn (Request $request) => Limit::perMinute(60)->by($request->user()->id));
        RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(5)->by(hash('sha256', strtolower((string) $request->input('email')).'|'.$request->ip())));
        RateLimiter::for('visitor-forms', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
