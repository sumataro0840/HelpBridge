<?php

namespace App\Policies;

use App\Models\HelpRequest;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function create(User $user, HelpRequest $helpRequest): bool
    {
        $helpRequest->loadMissing('matchedApplication');

        $isParticipant = $helpRequest->requester_id === $user->id
            || $helpRequest->matchedApplication?->helper_id === $user->id;

        return $helpRequest->status === HelpRequest::STATUS_COMPLETED
            && $isParticipant
            && ! $helpRequest->reviews()->where('reviewer_id', $user->id)->exists();
    }

    public function update(User $user, Review $review): bool
    {
        return $review->reviewer_id === $user->id;
    }

    public function delete(User $user, Review $review): bool
    {
        return $review->reviewer_id === $user->id;
    }
}
