<?php

namespace App\Http\Controllers;

use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Models\HelpRequest;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews)
    {
    }

    public function create(HelpRequest $helpRequest): View
    {
        $this->authorize('create', [Review::class, $helpRequest]);

        return view('reviews.create', ['helpRequest' => $helpRequest, 'review' => new Review()]);
    }

    public function store(StoreReviewRequest $request, HelpRequest $helpRequest): RedirectResponse
    {
        $helpRequest->load('matchedApplication');
        $this->reviews->create($helpRequest, $request->user(), $request->validated());

        return redirect()->route('help-requests.show', $helpRequest)->with('status', 'レビューを投稿しました。');
    }

    public function show(Review $review): View
    {
        $review->load(['helpRequest', 'reviewer', 'reviewee']);

        return view('reviews.show', compact('review'));
    }

    public function edit(Review $review): View
    {
        $this->authorize('update', $review);

        return view('reviews.edit', compact('review'));
    }

    public function update(UpdateReviewRequest $request, Review $review): RedirectResponse
    {
        $this->reviews->update($review, $request->validated());

        return redirect()->route('reviews.show', $review)->with('status', 'レビューを更新しました。');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        $helpRequest = $review->helpRequest;
        $this->reviews->delete($review);

        return redirect()->route('help-requests.show', $helpRequest)->with('status', 'レビューを削除しました。');
    }
}
