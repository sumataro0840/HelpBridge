<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProfileDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_help_request_index_shows_uid_search_result_and_recommendations(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer']);
        $target = User::factory()->create([
            'uid' => 'target_user',
            'name' => 'Target User',
            'languages' => '日本語, 英語',
        ]);
        User::factory()->create(['uid' => 'recommended_user', 'name' => 'Recommended User']);

        $this->actingAs($viewer)
            ->get(route('help-requests.index', ['user_uid' => $target->uid]))
            ->assertOk()
            ->assertSee('UID検索')
            ->assertSee('Target User')
            ->assertSee('おすすめプロフィール')
            ->assertSee('Recommended User');
    }

    public function test_user_profile_can_be_opened_by_uid(): void
    {
        $viewer = User::factory()->create(['uid' => 'viewer']);
        $target = User::factory()->create([
            'uid' => 'target_user',
            'name' => 'Target User',
            'bio' => 'Profile by UID.',
            'languages' => '日本語, 英語',
            'social_links' => ['x' => 'https://x.com/target_user'],
        ]);
        $reviewer = User::factory()->create(['uid' => 'reviewer_user']);
        $completedRequest = HelpRequest::factory()
            ->for($target, 'requester')
            ->create(['status' => HelpRequest::STATUS_COMPLETED]);
        $helperCompletedRequest = HelpRequest::factory()->create(['status' => HelpRequest::STATUS_COMPLETED]);

        Application::factory()
            ->for($helperCompletedRequest)
            ->for($target, 'helper')
            ->create();

        Review::factory()
            ->for($completedRequest)
            ->for($reviewer, 'reviewer')
            ->for($target, 'reviewee')
            ->create(['rating' => 4]);
        Review::factory()
            ->for($completedRequest)
            ->for(User::factory(), 'reviewer')
            ->for($target, 'reviewee')
            ->create(['rating' => 5]);

        $this->actingAs($viewer)
            ->get(route('users.show', $target))
            ->assertOk()
            ->assertSee('Target User')
            ->assertSee('UID: target_user')
            ->assertSee('Profile by UID.')
            ->assertSee('完了件数')
            ->assertSee('2件')
            ->assertSee('レビュー件数')
            ->assertSee('4.5')
            ->assertSee('https://x.com/target_user');
    }
}
