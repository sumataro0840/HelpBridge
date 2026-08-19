<?php

namespace App\Providers;

use App\Auth\RequestTokenGuard;
use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Models\Review;
use App\Models\Tweet;
use App\Models\UserReport;
use App\Policies\ApplicationPolicy;
use App\Policies\HelpRequestPolicy;
use App\Policies\MessagePolicy;
use App\Policies\ReviewPolicy;
use App\Policies\TweetPolicy;
use App\Policies\UserReportPolicy;
use App\Services\ApiTokenService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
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
        Auth::extend('api-token', function ($app) {
            $guard = new RequestTokenGuard(
                fn ($request) => $app->make(ApiTokenService::class)->authenticate($request),
                $app['request'],
            );

            $app->refresh('request', $guard, 'setRequest');

            return $guard;
        });

        Gate::policy(HelpRequest::class, HelpRequestPolicy::class);
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Message::class, MessagePolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
        Gate::policy(Tweet::class, TweetPolicy::class);
        Gate::policy(UserReport::class, UserReportPolicy::class);
    }
}
