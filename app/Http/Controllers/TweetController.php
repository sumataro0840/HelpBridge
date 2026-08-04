<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tweet\StoreTweetRequest;
use App\Http\Requests\Tweet\UpdateTweetRequest;
use App\Models\Tweet;
use App\Services\TweetService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TweetController extends Controller
{
    public function __construct(private readonly TweetService $tweets)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Tweet::class);

        $tweets = $this->tweets->paginate(auth()->user());

        return view('tweets.index', compact('tweets'));
    }

    public function create(): View
    {
        $this->authorize('create', Tweet::class);

        return view('tweets.create', ['tweet' => new Tweet()]);
    }

    public function store(StoreTweetRequest $request): RedirectResponse
    {
        $tweet = $this->tweets->create($request->user(), $request->validated());

        return redirect()->route('tweets.show', $tweet)->with('status', 'つぶやきを投稿しました。');
    }

    public function show(Tweet $tweet): View
    {
        $this->authorize('view', $tweet);

        $tweet->load('user')->loadCount('likes');

        return view('tweets.show', compact('tweet'));
    }

    public function edit(Tweet $tweet): View
    {
        $this->authorize('update', $tweet);

        return view('tweets.edit', compact('tweet'));
    }

    public function update(UpdateTweetRequest $request, Tweet $tweet): RedirectResponse
    {
        $this->tweets->update($tweet, $request->validated());

        return redirect()->route('tweets.show', $tweet)->with('status', 'つぶやきを更新しました。');
    }

    public function destroy(Tweet $tweet): RedirectResponse
    {
        $this->authorize('delete', $tweet);

        $this->tweets->delete($tweet);

        return redirect()->route('tweets.index')->with('status', 'つぶやきを削除しました。');
    }

    public function like(Tweet $tweet): RedirectResponse
    {
        $this->authorize('like', $tweet);

        $liked = $this->tweets->toggleLike($tweet, auth()->user());

        return back()->with('status', $liked ? 'いいねしました。' : 'いいねを取り消しました。');
    }
}
