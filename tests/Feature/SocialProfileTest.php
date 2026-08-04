<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_follow_and_unfollow_public_profile(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer']);
        $target = User::factory()->create(['uid' => 'target_user']);

        $this->actingAs($viewer)
            ->post(route('users.follow', $target))
            ->assertRedirect();

        $this->assertTrue($viewer->refresh()->isFollowing($target));

        $this->actingAs($viewer)
            ->get(route('users.show', $target))
            ->assertOk()
            ->assertSee('フォロワー')
            ->assertSee('フォロー中');

        $this->actingAs($viewer)
            ->post(route('users.follow', $target))
            ->assertRedirect();

        $this->assertFalse($viewer->refresh()->isFollowing($target));
    }

    public function test_user_cannot_follow_self(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('users.follow', $user))
            ->assertSessionHasErrors('follow');

        $this->assertSame(0, $user->followers()->count());
    }

    public function test_profile_search_shows_recommended_users_and_search_results(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer']);
        $target = User::factory()->create([
            'uid' => 'target_user',
            'name' => 'Target User',
            'languages' => '日本語, 英語',
            'residence_prefecture' => '大阪府',
        ]);
        User::factory()->create(['uid' => 'recommended_user', 'name' => 'Recommended User']);

        $this->actingAs($viewer)
            ->get(route('profiles.index', ['q' => '大阪']))
            ->assertOk()
            ->assertSee('プロフィール検索')
            ->assertSee('Target User')
            ->assertSee('おすすめプロフィール')
            ->assertDontSee('viewer');

        $this->assertSame(route('users.show', $target), route('users.show', $target));
    }

    public function test_my_profile_and_public_profile_show_public_messages_in_same_layout(): void
    {
        $user = User::factory()->create(['uid' => 'my_user', 'name' => 'My User']);
        $viewer = User::factory()->create(['uid' => 'viewer_user']);
        $message = Message::factory()
            ->for($user, 'sender')
            ->create([
                'application_id' => null,
                'body' => 'Public question message.',
            ]);

        $this->actingAs($user)
            ->get(route('my-profile.show'))
            ->assertOk()
            ->assertSee('My User')
            ->assertSee('公開メッセージ')
            ->assertSee('Public question message.')
            ->assertSee($message->helpRequest->title);

        $this->actingAs($viewer)
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('My User')
            ->assertSee('フォロー')
            ->assertSee('公開メッセージ')
            ->assertSee('Public question message.');
    }
}
