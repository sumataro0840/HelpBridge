<?php

namespace App\Policies;

use App\Models\Tweet;
use App\Models\User;

class TweetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Tweet $tweet): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Tweet $tweet): bool
    {
        return $tweet->user_id === $user->id;
    }

    public function delete(User $user, Tweet $tweet): bool
    {
        return $tweet->user_id === $user->id;
    }

    public function like(User $user, Tweet $tweet): bool
    {
        return true;
    }
}
