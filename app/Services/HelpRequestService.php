<?php

namespace App\Services;

use App\Models\HelpRequest;
use App\Models\User;
use App\Repositories\Contracts\HelpRequestRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class HelpRequestService
{
    public function __construct(private readonly HelpRequestRepositoryInterface $helpRequests)
    {
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->helpRequests->paginate($filters);
    }

    public function create(User $requester, array $data): HelpRequest
    {
        $helpRequest = $this->helpRequests->create([
            ...$data,
            'requester_id' => $requester->id,
            'status' => HelpRequest::STATUS_OPEN,
        ]);

        Log::info('Help request created.', ['help_request_id' => $helpRequest->id, 'requester_id' => $requester->id]);

        return $helpRequest;
    }

    public function update(HelpRequest $helpRequest, array $data): HelpRequest
    {
        $updated = $this->helpRequests->update($helpRequest, $data);

        Log::info('Help request updated.', ['help_request_id' => $helpRequest->id]);

        return $updated;
    }

    public function complete(HelpRequest $helpRequest): HelpRequest
    {
        $updated = $this->helpRequests->update($helpRequest, ['status' => HelpRequest::STATUS_COMPLETED]);

        Log::info('Help request completed.', ['help_request_id' => $helpRequest->id]);

        return $updated;
    }

    public function delete(HelpRequest $helpRequest): void
    {
        $this->helpRequests->delete($helpRequest);

        Log::info('Help request deleted.', ['help_request_id' => $helpRequest->id]);
    }
}
