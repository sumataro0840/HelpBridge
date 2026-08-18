<?php

namespace App\Policies;

use App\Models\HelpRequest;
use App\Models\User;

class HelpRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, HelpRequest $helpRequest): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, HelpRequest $helpRequest): bool
    {
        return $user->id === $helpRequest->requester_id
            && in_array($helpRequest->status, [HelpRequest::STATUS_OPEN, HelpRequest::STATUS_CLOSED], true);
    }

    public function delete(User $user, HelpRequest $helpRequest): bool
    {
        return $user->id === $helpRequest->requester_id && $helpRequest->status === HelpRequest::STATUS_OPEN;
    }

    public function complete(User $user, HelpRequest $helpRequest): bool
    {
        return $user->id === $helpRequest->requester_id && $helpRequest->status === HelpRequest::STATUS_MATCHED;
    }

    public function apply(User $user, HelpRequest $helpRequest): bool
    {
        $hasApplied = $helpRequest->relationLoaded('applications')
            ? $helpRequest->applications->contains('helper_id', $user->id)
            : $helpRequest->applications()->where('helper_id', $user->id)->exists();

        return $helpRequest->status === HelpRequest::STATUS_OPEN
            && $helpRequest->requester_id !== $user->id
            && ! $hasApplied;
    }

    public function viewApplications(User $user, HelpRequest $helpRequest): bool
    {
        return $user->id === $helpRequest->requester_id;
    }
}
