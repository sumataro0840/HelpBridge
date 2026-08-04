<?php

namespace App\Repositories\Contracts;

use App\Models\Tweet;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TweetRepositoryInterface
{
    public function paginate(?User $viewer, int $perPage = 15): LengthAwarePaginator;

    public function mediaForUser(User $user, int $perPage = 12): LengthAwarePaginator;

    public function likedByUser(User $user, ?User $viewer, int $perPage = 12): LengthAwarePaginator;

    public function create(array $data): Tweet;

    public function update(Tweet $tweet, array $data): Tweet;

    public function delete(Tweet $tweet): void;

    public function toggleLike(Tweet $tweet, User $user): bool;
}
