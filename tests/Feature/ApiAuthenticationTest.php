<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_fetch_current_user(): void
    {
        $user = User::factory()->create([
            'email' => 'ios@example.com',
            'password' => 'password',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'ios@example.com',
            'password' => 'password',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['access_token']);

        $token = $loginResponse->json('access_token');

        $this->assertNotSame($token, $user->refresh()->remember_token);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'ios@example.com');
    }

    public function test_api_routes_require_a_valid_bearer_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }
}
