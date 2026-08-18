<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RegisterRequest;
use App\Models\User;
use App\Services\ApiTokenService;
use App\Support\Locale;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly ApiTokenService $tokens) {}

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        return response()->json($this->issueToken($user, $credentials['device_name'] ?? 'web'));
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::create([
            'name' => $data['name'],
            'uid' => $data['uid'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'languages' => implode(', ', $data['languages'] ?? []),
            'bio' => $data['bio'] ?? null,
            'preferred_locale' => $data['preferred_locale'] ?? Locale::DEFAULT,
        ]);

        event(new Registered($user));

        return response()->json(
            $this->issueToken($user, $data['device_name'] ?? 'web'),
            JsonResponse::HTTP_CREATED,
        );
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->tokens->revoke($request->user(), $request->bearerToken());

        return response()->json([
            'message' => __('ui.logged_out'),
        ]);
    }

    private function issueToken(User $user, string $deviceName): array
    {
        $token = $this->tokens->issue($user, $deviceName);

        return [
            'token_type' => 'Bearer',
            'access_token' => $token,
            'user' => $this->userPayload($user),
        ];
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'uid' => $user->uid,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'preferred_locale' => $user->preferred_locale,
            'residence_prefecture' => $user->residence_prefecture,
            'languages' => $user->languageList(),
            'bio' => $user->bio,
            'avatar_url' => $user->avatarUrl(),
            'header_url' => $user->headerUrl(),
            'social_links' => $user->publicSocialLinks(),
            'created_at' => $user->created_at?->toISOString(),
        ];
    }
}
