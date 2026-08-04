<?php

namespace App\Repositories\Eloquent;

use App\Models\Tweet;
use App\Models\User;
use App\Repositories\Contracts\TweetRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TweetRepository implements TweetRepositoryInterface
{
    public function paginate(?User $viewer, int $perPage = 15): LengthAwarePaginator
    {
        return Tweet::query()
            ->with('user')
            ->withCount('likes')
            ->when($viewer, fn ($query) => $query->withExists([
                'likes as liked_by_current_user' => fn ($query) => $query->where('user_id', $viewer->id),
            ]))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function mediaForUser(User $user, int $perPage = 12): LengthAwarePaginator
    {
        return Tweet::query()
            ->whereBelongsTo($user)
            ->whereNotNull('image_path')
            ->withCount('likes')
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function likedByUser(User $user, ?User $viewer, int $perPage = 12): LengthAwarePaginator
    {
        return Tweet::query()
            ->whereHas('likes', fn ($query) => $query->where('user_id', $user->id))
            ->with('user')
            ->withCount('likes')
            ->when($viewer, fn ($query) => $query->withExists([
                'likes as liked_by_current_user' => fn ($query) => $query->where('user_id', $viewer->id),
            ]))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Tweet
    {
        return Tweet::create($data);
    }

    public function update(Tweet $tweet, array $data): Tweet
    {
        $tweet->update($data);

        return $tweet->refresh();
    }

    public function delete(Tweet $tweet): void
    {
        $tweet->delete();
    }

    public function toggleLike(Tweet $tweet, User $user): bool
    {
        $like = $tweet->likes()->where('user_id', $user->id)->first();

        if ($like) {
            $like->delete();

            return false;
        }

        $tweet->likes()->create(['user_id' => $user->id]);

        return true;
    }
}
