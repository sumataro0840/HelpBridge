<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Models\Review;
use App\Models\Tweet;
use App\Models\User;
use App\Policies\ApplicationPolicy;
use App\Policies\HelpRequestPolicy;
use App\Policies\MessagePolicy;
use App\Policies\ReviewPolicy;
use App\Policies\TweetPolicy;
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
        Auth::viaRequest('api-token', function ($request) {
            $token = $request->bearerToken();

            if (! $token) {
                return null;
            }

            return User::query()
                ->where('remember_token', hash('sha256', $token))
                ->first();
        });

        Gate::policy(HelpRequest::class, HelpRequestPolicy::class);
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Message::class, MessagePolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
        Gate::policy(Tweet::class, TweetPolicy::class);
    }
}
