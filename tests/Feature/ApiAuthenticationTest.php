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
        $this->assertDatabaseHas('api_tokens', [
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'ios@example.com');
    }

    public function test_api_routes_require_a_valid_bearer_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_user_can_register_and_use_returned_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New User',
            'uid' => 'new_user_001',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'preferred_locale' => 'vi',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.uid', 'new_user_001')
            ->assertJsonPath('user.preferred_locale', 'vi')
            ->assertJsonStructure(['access_token']);

        $this->assertDatabaseHas('users', [
            'uid' => 'new_user_001',
            'email' => 'new@example.com',
            'preferred_locale' => 'vi',
        ]);

        $this->withHeader('Authorization', 'Bearer '.$response->json('access_token'))
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'new@example.com');
    }

    public function test_api_registration_validates_unique_identity_and_password_confirmation(): void
    {
        User::factory()->create([
            'uid' => 'existing_user',
            'email' => 'existing@example.com',
        ]);

        $this->postJson('/api/register', [
            'name' => 'Duplicate User',
            'uid' => 'existing_user',
            'email' => 'existing@example.com',
            'password' => 'password',
            'password_confirmation' => 'different-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['uid', 'email', 'password']);
    }

    public function test_each_device_has_an_independent_token_and_logout_only_revokes_current_device(): void
    {
        $user = User::factory()->create([
            'email' => 'devices@example.com',
            'password' => 'password',
        ]);

        $webToken = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'React web',
        ])->json('access_token');

        $mobileToken = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'Expo mobile',
        ])->json('access_token');

        $this->assertNotSame($webToken, $mobileToken);
        $this->assertDatabaseCount('api_tokens', 2);

        $this->withHeader('Authorization', 'Bearer '.$mobileToken)
            ->postJson('/api/logout')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$mobileToken)
            ->getJson('/api/me')
            ->assertUnauthorized();

        $this->withHeader('Authorization', 'Bearer '.$webToken)
            ->getJson('/api/me')
            ->assertOk();

        $this->assertDatabaseCount('api_tokens', 1);
    }
}
