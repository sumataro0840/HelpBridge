<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserSummaryResource;
use App\Models\User;
use App\Services\UserBlockService;
use App\Services\UserProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ProfileRelationshipController extends Controller
{
    public function __construct(
        private readonly UserProfileService $profiles,
        private readonly UserBlockService $blocks,
    ) {}

    public function followers(Request $request, User $user): AnonymousResourceCollection
    {
        abort_if($this->profiles->cannotView($request->user(), $user), 404);

        return UserSummaryResource::collection($this->profiles->followers($request->user(), $user));
    }

    public function following(Request $request, User $user): AnonymousResourceCollection
    {
        abort_if($this->profiles->cannotView($request->user(), $user), 404);

        return UserSummaryResource::collection($this->profiles->following($request->user(), $user));
    }

    public function blocked(Request $request): AnonymousResourceCollection
    {
        return UserSummaryResource::collection($this->profiles->blockedUsers($request->user()));
    }

    public function block(Request $request, User $user): JsonResponse
    {
        try {
            $this->blocks->block($request->user(), $user);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['block' => __('ui.cannot_block_self')]);
        }

        return response()->json(['data' => ['blocked' => true]]);
    }

    public function unblock(Request $request, User $user): JsonResponse
    {
        $this->blocks->unblock($request->user(), $user);

        return response()->json(['data' => ['blocked' => false]]);
    }
}
