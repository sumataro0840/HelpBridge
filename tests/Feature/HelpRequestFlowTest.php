<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_help_request_and_another_user_can_apply(): void
    {
        $requester = User::factory()->create();
        $helper = User::factory()->requester()->create();

        $response = $this->actingAs($requester)->post('/help-requests', [
            'title' => 'City office support',
            'description' => 'Please help me submit residence documents.',
            'location' => 'Tokyo',
            'preferred_datetime' => now()->addWeek()->format('Y-m-d H:i:s'),
            'reward' => 3000,
            'language' => 'English',
        ]);

        $helpRequest = HelpRequest::firstOrFail();

        $response->assertRedirect(route('help-requests.show', $helpRequest));
        $this->assertSame(HelpRequest::STATUS_OPEN, $helpRequest->status);

        $this->actingAs($helper)->post(route('applications.store', $helpRequest), [
            'comment' => 'I can help in English and Japanese.',
        ])->assertRedirect(route('application-messages.index', Application::first()));

        $this->assertDatabaseHas('applications', [
            'help_request_id' => $helpRequest->id,
            'helper_id' => $helper->id,
            'status' => Application::STATUS_PENDING,
        ]);
    }

    public function test_application_chat_is_available_after_applying(): void
    {
        $requester = User::factory()->create();
        $helper = User::factory()->create();
        $otherHelper = User::factory()->create();
        $helpRequest = HelpRequest::factory()->for($requester, 'requester')->create();
        $application = Application::factory()
            ->for($helpRequest)
            ->for($helper, 'helper')
            ->create();

        $this->actingAs($helper)
            ->get(route('application-messages.index', $application))
            ->assertOk()
            ->assertSee('個別チャット');

        $this->actingAs($requester)
            ->post(route('application-messages.store', $application), [
                'body' => 'Thanks for applying. Can you meet tomorrow?',
            ])
            ->assertRedirect(route('application-messages.index', $application));

        $this->assertDatabaseHas('messages', [
            'help_request_id' => $helpRequest->id,
            'application_id' => $application->id,
            'sender_id' => $requester->id,
        ]);
        $this->assertSame(1, Message::count());

        $this->actingAs($otherHelper)
            ->get(route('application-messages.index', $application))
            ->assertForbidden();
    }

    public function test_public_help_request_messages_are_shown_under_request_detail(): void
    {
        $requester = User::factory()->create();
        $viewer = User::factory()->create();
        $helper = User::factory()->create();
        $helpRequest = HelpRequest::factory()->for($requester, 'requester')->create([
            'description' => 'Please help me at city office.',
        ]);
        $application = Application::factory()
            ->for($helpRequest)
            ->for($helper, 'helper')
            ->create();

        Message::factory()
            ->for($helpRequest)
            ->for($requester, 'sender')
            ->create(['body' => 'Can you speak slowly?']);
        Message::factory()
            ->for($helpRequest)
            ->for($helper, 'sender')
            ->for($application)
            ->create(['body' => 'This is private chat.']);

        $this->actingAs($viewer)
            ->get(route('help-requests.show', $helpRequest))
            ->assertOk()
            ->assertSee('Please help me at city office.')
            ->assertSee('メッセージ')
            ->assertSee('Can you speak slowly?')
            ->assertDontSee('This is private chat.');

        $this->actingAs($viewer)
            ->post(route('messages.store', $helpRequest), [
                'body' => 'I can answer here.',
            ])
            ->assertRedirect(route('help-requests.show', $helpRequest).'#messages');

        $this->assertDatabaseHas('messages', [
            'help_request_id' => $helpRequest->id,
            'application_id' => null,
            'sender_id' => $viewer->id,
            'body' => 'I can answer here.',
        ]);
    }

    public function test_requester_can_accept_complete_and_review(): void
    {
        $requester = User::factory()->create();
        $helper = User::factory()->create();
        $helpRequest = HelpRequest::factory()->for($requester, 'requester')->create();
        $application = Application::factory()
            ->for($helpRequest)
            ->for($helper, 'helper')
            ->create();

        $this->actingAs($requester)
            ->patch(route('applications.accept', $application))
            ->assertRedirect(route('applications.index', $helpRequest));

        $this->assertSame(HelpRequest::STATUS_MATCHED, $helpRequest->refresh()->status);
        $this->assertSame($application->id, $helpRequest->matched_application_id);

        $this->actingAs($requester)
            ->patch(route('help-requests.complete', $helpRequest))
            ->assertRedirect(route('help-requests.show', $helpRequest));

        $this->assertSame(HelpRequest::STATUS_COMPLETED, $helpRequest->refresh()->status);

        $this->actingAs($requester)
            ->post(route('reviews.store', $helpRequest), [
                'rating' => 5,
                'comment' => 'Great support.',
            ])
            ->assertRedirect(route('help-requests.show', $helpRequest));

        $this->assertDatabaseHas('reviews', [
            'help_request_id' => $helpRequest->id,
            'reviewer_id' => $requester->id,
            'reviewee_id' => $helper->id,
            'rating' => 5,
        ]);
        $this->assertSame(1, Review::count());
    }
}
