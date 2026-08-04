<?php

namespace App\Services;

use App\Models\HelpRequest;
use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Support\Facades\Log;

class ReviewService
{
    public function __construct(private readonly ReviewRepositoryInterface $reviews)
    {
    }

    public function create(HelpRequest $helpRequest, User $reviewer, array $data): Review
    {
        $revieweeId = $helpRequest->requester_id === $reviewer->id
            ? $helpRequest->matchedApplication->helper_id
            : $helpRequest->requester_id;

        $review = $this->reviews->create([
            'help_request_id' => $helpRequest->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $revieweeId,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        Log::info('Review created.', ['review_id' => $review->id, 'help_request_id' => $helpRequest->id]);

        return $review;
    }

    public function update(Review $review, array $data): Review
    {
        return $this->reviews->update($review, $data);
    }

    public function delete(Review $review): void
    {
        $this->reviews->delete($review);
    }
}
