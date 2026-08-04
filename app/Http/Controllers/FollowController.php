<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserFollowService;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

class FollowController extends Controller
{
    public function __construct(private readonly UserFollowService $follows)
    {
    }

    public function toggle(User $user): RedirectResponse
    {
        try {
            $followed = $this->follows->toggle(auth()->user(), $user);
        } catch (InvalidArgumentException) {
            return back()->withErrors(['follow' => '自分自身はフォローできません。']);
        }

        return back()->with('status', $followed ? 'フォローしました。' : 'フォローを解除しました。');
    }
}
