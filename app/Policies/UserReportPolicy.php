<?php

namespace App\Policies;

use App\Models\User;

class UserReportPolicy
{
    public function create(User $reporter, User $reportedUser): bool
    {
        return ! $reporter->is($reportedUser);
    }
}
