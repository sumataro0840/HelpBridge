<?php

namespace App\Repositories\Contracts;

use App\Models\HelpRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface HelpRequestRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function create(array $data): HelpRequest;

    public function update(HelpRequest $helpRequest, array $data): HelpRequest;

    public function delete(HelpRequest $helpRequest): void;
}
