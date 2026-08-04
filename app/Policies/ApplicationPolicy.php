<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\User;

class ApplicationPolicy
{
    public function accept(User $user, Application $application): bool
    {
        $application->loadMissing('helpRequest');

        return $application->helpRequest->requester_id === $user->id
            && $application->helpRequest->status === HelpRequest::STATUS_OPEN
            && $application->status === Application::STATUS_PENDING;
    }
}
