<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class UserFollowService
{
    public function toggle(User $follower, User $following): bool
    {
        if ($follower->is($following)) {
            throw new InvalidArgumentException('Users cannot follow themselves.');
        }

        if ($follower->hasBlockRelationshipWith($following)) {
            throw new InvalidArgumentException('Blocked users cannot follow each other.');
        }

        if ($follower->isFollowing($following)) {
            $follower->following()->detach($following->id);

            Log::info('User unfollowed.', ['follower_id' => $follower->id, 'following_id' => $following->id]);

            return false;
        }

        $follower->following()->attach($following->id);

        Log::info('User followed.', ['follower_id' => $follower->id, 'following_id' => $following->id]);

        return true;
    }
}
