<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UserBlockService
{
    public function block(User $blocker, User $blocked): void
    {
        if ($blocker->is($blocked)) {
            throw new InvalidArgumentException('Users cannot block themselves.');
        }

        DB::transaction(function () use ($blocker, $blocked): void {
            $blocker->blockedUsers()->syncWithoutDetaching([$blocked->id]);

            DB::table('user_follows')
                ->where(function ($query) use ($blocker, $blocked): void {
                    $query->where('follower_id', $blocker->id)->where('following_id', $blocked->id);
                })
                ->orWhere(function ($query) use ($blocker, $blocked): void {
                    $query->where('follower_id', $blocked->id)->where('following_id', $blocker->id);
                })
                ->delete();
        });
    }

    public function unblock(User $blocker, User $blocked): void
    {
        $blocker->blockedUsers()->detach($blocked->id);
    }
}
