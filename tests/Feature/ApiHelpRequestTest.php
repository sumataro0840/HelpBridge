<?php

namespace Tests\Feature;

use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiHelpRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_list_and_view_help_requests(): void
    {
        $requester = User::factory()->create();
        $viewer = User::factory()->create();
        $helpRequest = HelpRequest::factory()->for($requester, 'requester')->create([
            'title' => 'City office support',
            'location' => 'Tokyo',
        ]);

        $this->withTokenFor($viewer)
            ->getJson('/api/help-requests')
            ->assertOk()
            ->assertJsonPath('data.0.id', $helpRequest->id)
            ->assertJsonPath('data.0.requester.name', $requester->name);

        $this->withTokenFor($viewer)
            ->getJson('/api/help-requests/'.$helpRequest->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'City office support')
            ->assertJsonPath('data.requester.uid', $requester->uid)
            ->assertJsonPath('data.permissions.update', false)
            ->assertJsonPath('data.permissions.delete', false);

        $this->withTokenFor($requester)
            ->getJson('/api/help-requests/'.$helpRequest->id)
            ->assertOk()
            ->assertJsonPath('data.permissions.update', true)
            ->assertJsonPath('data.permissions.delete', true);
    }

    public function test_authenticated_user_can_create_help_request(): void
    {
        $requester = User::factory()->create();

        $response = $this->withTokenFor($requester)
            ->postJson('/api/help-requests', [
                'title' => 'Hospital visit support',
                'description' => 'Please help me at reception.',
                'location' => 'Osaka',
                'preferred_datetime' => now()->addWeek()->format('Y-m-d H:i:s'),
                'reward' => 4000,
                'language' => 'English',
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.title', 'Hospital visit support')
            ->assertJsonPath('data.status', HelpRequest::STATUS_OPEN);

        $this->assertDatabaseHas('help_requests', [
            'requester_id' => $requester->id,
            'title' => 'Hospital visit support',
            'status' => HelpRequest::STATUS_OPEN,
        ]);
    }

    public function test_help_request_api_requires_authentication(): void
    {
        $this->getJson('/api/help-requests')->assertUnauthorized();
    }

    public function test_api_uses_requested_supported_locale(): void
    {
        $requester = User::factory()->create(['preferred_locale' => 'en']);

        $this->withTokenFor($requester)
            ->withHeader('X-HelpBridge-Locale', 'ja')
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'ログアウトしました。');
    }

    private function withTokenFor(User $user): self
    {
        $token = 'test-token-'.$user->id;

        $user->forceFill([
            'remember_token' => hash('sha256', $token),
        ])->save();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }
}
