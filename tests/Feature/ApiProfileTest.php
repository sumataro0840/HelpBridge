<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_user_can_list_followers_and_following(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer_user']);
        $target = User::factory()->create(['uid' => 'target_user']);
        $follower = User::factory()->create(['uid' => 'follower_user']);
        $following = User::factory()->create(['uid' => 'following_user']);
        $follower->following()->attach($target);
        $target->following()->attach($following);

        $this->withTokenFor($viewer)
            ->getJson('/api/profiles/'.$target->uid.'/followers')
            ->assertOk()
            ->assertJsonPath('data.0.uid', 'follower_user');

        $this->withTokenFor($viewer)
            ->getJson('/api/profiles/'.$target->uid.'/following')
            ->assertOk()
            ->assertJsonPath('data.0.uid', 'following_user');
    }

    public function test_blocking_removes_follows_and_hides_profiles_from_both_users(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer_user']);
        $target = User::factory()->create(['uid' => 'target_user']);
        $viewer->following()->attach($target);
        $target->following()->attach($viewer);

        $this->withTokenFor($viewer)
            ->putJson('/api/profiles/'.$target->uid.'/block')
            ->assertOk()
            ->assertJsonPath('data.blocked', true);

        $this->assertTrue($viewer->hasBlocked($target));
        $this->assertFalse($viewer->isFollowing($target));
        $this->assertFalse($target->isFollowing($viewer));

        $this->withTokenFor($viewer)->getJson('/api/profiles/'.$target->uid)->assertNotFound();
        $this->withTokenFor($target)->getJson('/api/profiles/'.$viewer->uid)->assertNotFound();
        $this->withTokenFor($viewer)->getJson('/api/profiles?q=target')->assertJsonMissing(['uid' => 'target_user']);
        $this->withTokenFor($viewer)
            ->getJson('/api/profile/blocked-users')
            ->assertOk()
            ->assertJsonPath('data.0.uid', 'target_user');

        $this->withTokenFor($viewer)
            ->deleteJson('/api/profiles/'.$target->uid.'/block')
            ->assertOk()
            ->assertJsonPath('data.blocked', false);
        $this->withTokenFor($viewer)->getJson('/api/profiles/'.$target->uid)->assertOk();
    }

    public function test_user_can_report_another_user_but_not_self(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer_user']);
        $target = User::factory()->create(['uid' => 'target_user']);

        $this->withTokenFor($viewer)
            ->postJson('/api/profiles/'.$target->uid.'/reports', [
                'reason' => 'harassment',
                'details' => 'Repeated unwanted contact.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('user_reports', [
            'reporter_id' => $viewer->id,
            'reported_user_id' => $target->id,
            'reason' => 'harassment',
        ]);

        $this->withTokenFor($viewer)
            ->postJson('/api/profiles/'.$viewer->uid.'/reports', ['reason' => 'spam'])
            ->assertForbidden();
    }

    public function test_user_can_upload_profile_images(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $token = 'profile-token-'.$user->id;
        $user->forceFill(['remember_token' => hash('sha256', $token)])->save();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->post('/api/profile', [
                '_method' => 'PATCH',
                'name' => $user->name,
                'uid' => $user->uid,
                'email' => $user->email,
                'preferred_locale' => 'ja',
                'residence_prefecture' => '東京都',
                'languages' => ['日本語'],
                'bio' => 'Profile with images.',
                'social_links' => [],
                'avatar' => UploadedFile::fake()->createWithContent('avatar.png', $png),
                'header' => UploadedFile::fake()->createWithContent('header.png', $png),
            ], ['Accept' => 'application/json']);

        $response->assertOk()->assertJsonPath('data.bio', 'Profile with images.');
        $user->refresh();
        Storage::disk('public')->assertExists($user->avatar_path);
        Storage::disk('public')->assertExists($user->header_path);
        $this->assertNotNull($response->json('data.avatar_url'));
        $this->assertNotNull($response->json('data.header_url'));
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
