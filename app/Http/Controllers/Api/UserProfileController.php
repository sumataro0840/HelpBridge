<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Http\Resources\UserProfileResource;
use App\Http\Resources\UserSummaryResource;
use App\Models\User;
use App\Services\UserProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserProfileController extends Controller
{
    public function __construct(private readonly UserProfileService $profiles) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $request->string('q')->trim()->toString();
        $users = $this->profiles->search($request->user(), $query);
        $recommended = $this->profiles->recommended($request->user());

        return UserSummaryResource::collection($users)->additional([
            'recommended' => UserSummaryResource::collection($recommended)->resolve($request),
        ]);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        abort_if($this->profiles->cannotView($request->user(), $user), 404);

        $profile = $this->profiles->publicProfile($user, $request->user());
        $messages = $this->profiles->publicMessages($user);

        return response()->json([
            'data' => (new UserProfileResource($user, $profile))->resolve($request),
            'public_messages' => [
                'data' => MessageResource::collection($messages->getCollection())->resolve($request),
                'meta' => [
                    'current_page' => $messages->currentPage(),
                    'last_page' => $messages->lastPage(),
                    'per_page' => $messages->perPage(),
                    'total' => $messages->total(),
                ],
            ],
        ]);
    }
}
