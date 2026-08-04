<?php

namespace App\Services;

use App\Models\Tweet;
use App\Models\User;
use App\Repositories\Contracts\TweetRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TweetService
{
    public function __construct(private readonly TweetRepositoryInterface $tweets)
    {
    }

    public function paginate(?User $viewer): LengthAwarePaginator
    {
        return $this->tweets->paginate($viewer);
    }

    public function mediaForUser(User $user): LengthAwarePaginator
    {
        return $this->tweets->mediaForUser($user);
    }

    public function likedByUser(User $user, ?User $viewer): LengthAwarePaginator
    {
        return $this->tweets->likedByUser($user, $viewer);
    }

    public function create(User $user, array $data): Tweet
    {
        if (isset($data['image'])) {
            $data['image_path'] = $data['image']->store('tweets', 'public');
            unset($data['image']);
        }

        $tweet = $this->tweets->create([
            ...$data,
            'user_id' => $user->id,
        ]);

        Log::info('Tweet created.', ['tweet_id' => $tweet->id, 'user_id' => $user->id]);

        return $tweet;
    }

    public function update(Tweet $tweet, array $data): Tweet
    {
        if (isset($data['image'])) {
            if ($tweet->image_path) {
                Storage::disk('public')->delete($tweet->image_path);
            }

            $data['image_path'] = $data['image']->store('tweets', 'public');
            unset($data['image']);
        }

        $updated = $this->tweets->update($tweet, $data);

        Log::info('Tweet updated.', ['tweet_id' => $tweet->id]);

        return $updated;
    }

    public function delete(Tweet $tweet): void
    {
        if ($tweet->image_path) {
            Storage::disk('public')->delete($tweet->image_path);
        }

        $this->tweets->delete($tweet);

        Log::info('Tweet deleted.', ['tweet_id' => $tweet->id]);
    }

    public function toggleLike(Tweet $tweet, User $user): bool
    {
        $liked = $this->tweets->toggleLike($tweet, $user);

        Log::info('Tweet like toggled.', ['tweet_id' => $tweet->id, 'user_id' => $user->id, 'liked' => $liked]);

        return $liked;
    }
}
