<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserFollowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class FollowController extends Controller
{
    public function __construct(private readonly UserFollowService $follows) {}

    public function toggle(Request $request, User $user): JsonResponse
    {
        try {
            $following = $this->follows->toggle($request->user(), $user);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'follow' => __('ui.cannot_follow_self'),
            ]);
        }

        return response()->json([
            'data' => [
                'following' => $following,
                'followers_count' => $user->followers()->count(),
            ],
        ]);
    }
}
