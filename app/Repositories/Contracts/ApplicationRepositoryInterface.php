<?php

namespace App\Repositories\Contracts;

use App\Models\Application;
use App\Models\HelpRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApplicationRepositoryInterface
{
    public function forHelpRequest(HelpRequest $helpRequest, int $perPage = 10): LengthAwarePaginator;

    public function create(array $data): Application;

    public function accept(Application $application): Application;
}
