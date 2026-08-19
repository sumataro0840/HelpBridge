<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Resources\CurrentUserProfileResource;
use App\Models\User;
use App\Services\UserProfileService;
use App\Support\Locale;
use App\Support\Prefecture;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly UserProfileService $profiles) {}

    public function show(Request $request): JsonResponse
    {
        return $this->response($request, $request->user());
    }

    public function update(ProfileUpdateRequest $request): JsonResponse
    {
        $user = $this->profiles->update($request->user(), $request->validated());

        return $this->response($request, $user);
    }

    private function response(Request $request, User $user): JsonResponse
    {
        return response()->json([
            'data' => (new CurrentUserProfileResource($user))->resolve($request),
            'options' => [
                'languages' => User::LANGUAGE_OPTIONS,
                'locales' => Locale::OPTIONS,
                'prefectures' => Prefecture::OPTIONS,
            ],
        ]);
    }
}
