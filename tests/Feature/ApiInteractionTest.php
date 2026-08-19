<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiInteractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_helper_can_apply_chat_and_be_accepted_by_requester(): void
    {
        $requester = User::factory()->create();
        $helper = User::factory()->create();
        $outsider = User::factory()->create();
        $helpRequest = HelpRequest::factory()->for($requester, 'requester')->create();

        $apply = $this->withTokenFor($helper)
            ->postJson('/api/help-requests/'.$helpRequest->id.'/applications', [
                'comment' => 'I can help in English.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.helper.uid', $helper->uid)
            ->assertJsonPath('data.permissions.view_messages', true);

        $applicationId = $apply->json('data.id');

        $this->withTokenFor($helper)
            ->getJson('/api/help-requests/'.$helpRequest->id)
            ->assertOk()
            ->assertJsonPath('data.current_user_application.id', $applicationId)
            ->assertJsonPath('data.permissions.apply', false);

        $this->withTokenFor($helper)
            ->postJson('/api/applications/'.$applicationId.'/messages', ['body' => 'Private hello.'])
            ->assertCreated()
            ->assertJsonPath('data.sender.uid', $helper->uid);

        $this->withTokenFor($requester)
            ->getJson('/api/applications/'.$applicationId.'/messages')
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Private hello.')
            ->assertJsonPath('application.id', $applicationId);

        $this->withTokenFor($outsider)
            ->getJson('/api/applications/'.$applicationId.'/messages')
            ->assertForbidden();

        $this->withTokenFor($requester)
            ->getJson('/api/help-requests/'.$helpRequest->id.'/applications')
            ->assertOk()
            ->assertJsonPath('data.0.permissions.accept', true);

        $this->withTokenFor($requester)
            ->patchJson('/api/applications/'.$applicationId.'/accept')
            ->assertOk()
            ->assertJsonPath('data.status', Application::STATUS_ACCEPTED);

        $this->assertSame(HelpRequest::STATUS_MATCHED, $helpRequest->refresh()->status);
        $this->assertSame($applicationId, $helpRequest->matched_application_id);
    }

    public function test_public_message_api_supports_create_update_delete_with_authorization(): void
    {
        $requester = User::factory()->create();
        $author = User::factory()->create();
        $other = User::factory()->create();
        $helpRequest = HelpRequest::factory()->for($requester, 'requester')->create();

        $created = $this->withTokenFor($author)
            ->postJson('/api/help-requests/'.$helpRequest->id.'/messages', ['body' => 'Public hello.'])
            ->assertCreated()
            ->assertJsonPath('data.permissions.update', true);

        $messageId = $created->json('data.id');

        $this->withTokenFor($other)
            ->patchJson('/api/messages/'.$messageId, ['body' => 'Unauthorized edit.'])
            ->assertForbidden();

        $this->withTokenFor($author)
            ->patchJson('/api/messages/'.$messageId, ['body' => 'Updated public hello.'])
            ->assertOk()
            ->assertJsonPath('data.body', 'Updated public hello.');

        $this->withTokenFor($other)
            ->getJson('/api/help-requests/'.$helpRequest->id.'/messages')
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Updated public hello.')
            ->assertJsonPath('data.0.permissions.update', false);

        $this->withTokenFor($author)
            ->deleteJson('/api/messages/'.$messageId)
            ->assertNoContent();

        $this->assertDatabaseMissing('messages', ['id' => $messageId]);
    }

    public function test_completed_request_participant_can_create_update_and_delete_review(): void
    {
        $requester = User::factory()->create();
        $helper = User::factory()->create();
        $helpRequest = HelpRequest::factory()
            ->for($requester, 'requester')
            ->create(['status' => HelpRequest::STATUS_MATCHED]);
        $application = Application::factory()
            ->for($helpRequest)
            ->for($helper, 'helper')
            ->create(['status' => Application::STATUS_ACCEPTED]);
        $helpRequest->update([
            'status' => HelpRequest::STATUS_COMPLETED,
            'matched_application_id' => $application->id,
        ]);

        $this->withTokenFor($requester)
            ->getJson('/api/help-requests/'.$helpRequest->id)
            ->assertOk()
            ->assertJsonPath('data.permissions.review', true);

        $created = $this->withTokenFor($requester)
            ->postJson('/api/help-requests/'.$helpRequest->id.'/reviews', [
                'rating' => 5,
                'comment' => 'Excellent support.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.reviewee.uid', $helper->uid)
            ->assertJsonPath('data.permissions.update', true);

        $reviewId = $created->json('data.id');

        $this->withTokenFor($requester)
            ->getJson('/api/help-requests/'.$helpRequest->id)
            ->assertOk()
            ->assertJsonPath('data.permissions.review', false)
            ->assertJsonPath('data.reviews.0.id', $reviewId);

        $this->withTokenFor($requester)
            ->postJson('/api/help-requests/'.$helpRequest->id.'/reviews', [
                'rating' => 4,
                'comment' => 'Duplicate review.',
            ])
            ->assertForbidden();

        $this->withTokenFor($requester)
            ->patchJson('/api/reviews/'.$reviewId, ['rating' => 4, 'comment' => 'Updated review.'])
            ->assertOk()
            ->assertJsonPath('data.rating', 4);

        $this->withTokenFor($helper)
            ->deleteJson('/api/reviews/'.$reviewId)
            ->assertForbidden();

        $this->withTokenFor($requester)
            ->deleteJson('/api/reviews/'.$reviewId)
            ->assertNoContent();

        $this->assertDatabaseMissing('reviews', ['id' => $reviewId]);
    }

    private function withTokenFor(User $user): self
    {
        $token = 'interaction-token-'.$user->id;

        $user->forceFill([
            'remember_token' => hash('sha256', $token),
        ])->save();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }
}
