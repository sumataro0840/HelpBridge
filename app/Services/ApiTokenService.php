<?php

namespace App\Services;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiTokenService
{
    public function issue(User $user, string $name): string
    {
        $plainTextToken = Str::random(80);
        $expirationDays = (int) config('auth.api_tokens.expiration_days', 365);

        $user->apiTokens()->create([
            'name' => Str::limit(trim($name) ?: 'unknown-device', 100, ''),
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => $expirationDays > 0 ? now()->addDays($expirationDays) : null,
        ]);

        return $plainTextToken;
    }

    public function authenticate(Request $request): ?User
    {
        $plainTextToken = $request->bearerToken();

        if (! $plainTextToken) {
            return null;
        }

        $token = ApiToken::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $plainTextToken))
            ->first();

        if ($token) {
            if ($token->expires_at?->isPast()) {
                return null;
            }

            if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinutes(5))) {
                $token->forceFill(['last_used_at' => now()])->saveQuietly();
            }

            return $token->user;
        }

        // Keep API tokens issued before the multi-device migration valid.
        return User::query()
            ->where('remember_token', hash('sha256', $plainTextToken))
            ->first();
    }

    public function revoke(User $user, ?string $plainTextToken): void
    {
        if (! $plainTextToken) {
            return;
        }

        $deleted = $user->apiTokens()
            ->where('token_hash', hash('sha256', $plainTextToken))
            ->delete();

        if ($deleted === 0 && hash_equals((string) $user->remember_token, hash('sha256', $plainTextToken))) {
            $user->forceFill(['remember_token' => null])->save();
        }
    }
}
