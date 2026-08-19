<?php

namespace App\Repositories\Eloquent;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Repositories\Contracts\ApplicationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ApplicationRepository implements ApplicationRepositoryInterface
{
    public function forHelpRequest(HelpRequest $helpRequest, int $perPage = 10): LengthAwarePaginator
    {
        return $helpRequest->applications()
            ->with(['helper', 'helpRequest'])
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $data): Application
    {
        return Application::create($data);
    }

    public function accept(Application $application): Application
    {
        return DB::transaction(function () use ($application): Application {
            $application->load('helpRequest.applications');
            $helpRequest = $application->helpRequest;

            $helpRequest->applications()
                ->whereKeyNot($application->id)
                ->update(['status' => Application::STATUS_REJECTED]);

            $application->update(['status' => Application::STATUS_ACCEPTED]);
            $helpRequest->update([
                'status' => HelpRequest::STATUS_MATCHED,
                'matched_application_id' => $application->id,
            ]);

            return $application->refresh();
        });
    }
}
