<?php

namespace App\Repositories\Eloquent;

use App\Models\HelpRequest;
use App\Repositories\Contracts\HelpRequestRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class HelpRequestRepository implements HelpRequestRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return HelpRequest::query()
            ->with(['requester', 'matchedApplication.helper'])
            ->search($filters)
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): HelpRequest
    {
        return HelpRequest::create($data);
    }

    public function update(HelpRequest $helpRequest, array $data): HelpRequest
    {
        $helpRequest->update($data);

        return $helpRequest->refresh();
    }

    public function delete(HelpRequest $helpRequest): void
    {
        $helpRequest->delete();
    }
}
