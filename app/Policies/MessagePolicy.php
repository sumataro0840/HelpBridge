<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function viewAny(User $user, HelpRequest|Application $chatTarget): bool
    {
        return $chatTarget instanceof Application
            ? $this->canParticipateInApplication($user, $chatTarget)
            : $this->canParticipate($user, $chatTarget);
    }

    public function create(User $user, HelpRequest|Application $chatTarget): bool
    {
        return $chatTarget instanceof Application
            ? $this->canParticipateInApplication($user, $chatTarget)
            : $this->canParticipate($user, $chatTarget);
    }

    public function update(User $user, Message $message): bool
    {
        return $message->sender_id === $user->id;
    }

    public function delete(User $user, Message $message): bool
    {
        return $message->sender_id === $user->id;
    }

    private function canParticipate(User $user, HelpRequest $helpRequest): bool
    {
        return true;
    }

    private function canParticipateInApplication(User $user, Application $application): bool
    {
        $application->loadMissing('helpRequest');

        return $application->helper_id === $user->id
            || $application->helpRequest->requester_id === $user->id;
    }
}
