<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\HelpRequest;
use App\Models\Review;
use App\Services\ReviewService;
use Symfony\Component\HttpFoundation\Response;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function store(StoreReviewRequest $request, HelpRequest $helpRequest): Response
    {
        $helpRequest->load('matchedApplication');
        $review = $this->reviews
            ->create($helpRequest, $request->user(), $request->validated())
            ->load(['reviewer', 'reviewee']);

        return (new ReviewResource($review))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateReviewRequest $request, Review $review): ReviewResource
    {
        return new ReviewResource(
            $this->reviews->update($review, $request->validated())->load(['reviewer', 'reviewee'])
        );
    }

    public function destroy(Review $review): Response
    {
        $this->authorize('delete', $review);
        $this->reviews->delete($review);

        return response()->noContent();
    }
}
