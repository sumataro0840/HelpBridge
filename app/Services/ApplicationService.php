<?php

namespace App\Services;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\User;
use App\Repositories\Contracts\ApplicationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class ApplicationService
{
    public function __construct(private readonly ApplicationRepositoryInterface $applications)
    {
    }

    public function forHelpRequest(HelpRequest $helpRequest): LengthAwarePaginator
    {
        return $this->applications->forHelpRequest($helpRequest);
    }

    public function apply(HelpRequest $helpRequest, User $helper, array $data): Application
    {
        $application = $this->applications->create([
            'help_request_id' => $helpRequest->id,
            'helper_id' => $helper->id,
            'comment' => $data['comment'],
            'status' => Application::STATUS_PENDING,
        ]);

        Log::info('Application submitted.', ['application_id' => $application->id, 'help_request_id' => $helpRequest->id]);

        return $application;
    }

    public function accept(Application $application): Application
    {
        $accepted = $this->applications->accept($application);

        Log::info('Application accepted.', ['application_id' => $application->id]);

        return $accepted;
    }
}
