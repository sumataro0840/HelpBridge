<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_search_profiles_and_receive_recommendations(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer_user']);
        $target = User::factory()->create([
            'uid' => 'target_user',
            'name' => 'Target User',
            'residence_prefecture' => '大阪府',
        ]);
        User::factory()->create(['uid' => 'recommended_user']);

        $this->withTokenFor($viewer)
            ->getJson('/api/profiles?q='.urlencode('大阪'))
            ->assertOk()
            ->assertJsonPath('data.0.uid', $target->uid)
            ->assertJsonMissing(['uid' => $viewer->uid])
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'last_page', 'total'],
                'recommended',
            ]);
    }

    public function test_public_profile_exposes_statistics_and_public_messages_without_email(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer_user']);
        $target = User::factory()->create([
            'uid' => 'target_user',
            'email' => 'private@example.com',
            'social_links' => ['x' => 'https://x.com/target_user'],
        ]);
        $completed = HelpRequest::factory()
            ->for($target, 'requester')
            ->create(['status' => HelpRequest::STATUS_COMPLETED]);
        $helperRequest = HelpRequest::factory()->create(['status' => HelpRequest::STATUS_COMPLETED]);
        Application::factory()->for($helperRequest)->for($target, 'helper')->create();
        Review::factory()
            ->for($completed)
            ->for(User::factory(), 'reviewer')
            ->for($target, 'reviewee')
            ->create(['rating' => 5]);
        $message = Message::factory()->for($target, 'sender')->create([
            'application_id' => null,
            'body' => 'Public profile message.',
        ]);

        $this->withTokenFor($viewer)
            ->getJson('/api/profiles/'.$target->uid)
            ->assertOk()
            ->assertJsonPath('data.uid', 'target_user')
            ->assertJsonPath('data.statistics.completed_count', 2)
            ->assertJsonPath('data.statistics.review_count', 1)
            ->assertJsonPath('data.statistics.average_rating', 5)
            ->assertJsonPath('data.permissions.follow', true)
            ->assertJsonPath('public_messages.data.0.body', 'Public profile message.')
            ->assertJsonPath('public_messages.data.0.help_request.id', $message->help_request_id)
            ->assertJsonMissing(['email' => 'private@example.com']);
    }

    public function test_user_can_fetch_and_update_own_profile(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->withTokenFor($user)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonStructure(['options' => ['languages', 'locales', 'prefectures']]);

        $this->withTokenFor($user)
            ->patchJson('/api/profile', [
                'name' => 'Updated User',
                'uid' => 'updated_user',
                'email' => 'updated@example.com',
                'preferred_locale' => 'ko',
                'residence_prefecture' => '東京都',
                'languages' => ['日本語', '韓国語'],
                'bio' => 'Updated biography.',
                'social_links' => [
                    'x' => 'https://x.com/updated_user',
                    'instagram' => '',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated User')
            ->assertJsonPath('data.languages.1', '韓国語')
            ->assertJsonPath('data.social_links.x', 'https://x.com/updated_user');

        $user->refresh();
        $this->assertSame('updated@example.com', $user->email);
        $this->assertSame('日本語, 韓国語', $user->languages);
        $this->assertNull($user->email_verified_at);
    }

    public function test_profile_update_validates_private_profile_fields(): void
    {
        $user = User::factory()->create();

        $this->withTokenFor($user)
            ->patchJson('/api/profile', [
                'name' => '',
                'uid' => 'x',
                'email' => 'invalid',
                'preferred_locale' => 'fr',
                'residence_prefecture' => '東京',
                'languages' => ['フランス語'],
                'social_links' => ['x' => 'not-a-url'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'uid',
                'email',
                'preferred_locale',
                'residence_prefecture',
                'languages.0',
                'social_links.x',
            ]);
    }

    public function test_user_can_follow_and_unfollow_profile_but_cannot_follow_self(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer_user']);
        $target = User::factory()->create(['uid' => 'target_user']);

        $this->withTokenFor($viewer)
            ->postJson('/api/profiles/'.$target->uid.'/follow')
            ->assertOk()
            ->assertJsonPath('data.following', true)
            ->assertJsonPath('data.followers_count', 1);

        $this->assertTrue($viewer->refresh()->isFollowing($target));

        $this->withTokenFor($viewer)
            ->postJson('/api/profiles/'.$target->uid.'/follow')
            ->assertOk()
            ->assertJsonPath('data.following', false)
            ->assertJsonPath('data.followers_count', 0);

        $this->withTokenFor($viewer)
            ->postJson('/api/profiles/'.$viewer->uid.'/follow')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('follow');
    }

    public function test_profile_api_requires_authentication(): void
    {
        $this->getJson('/api/profile')->assertUnauthorized();
        $this->getJson('/api/profiles')->assertUnauthorized();
    }

    private function withTokenFor(User $user): self
    {
        $token = 'profile-token-'.$user->id;

        $user->forceFill([
            'remember_token' => hash('sha256', $token),
        ])->save();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }
}
