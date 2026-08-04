<?php

namespace App\Repositories\Contracts;

use App\Models\HelpRequest;
use App\Models\Application;
use App\Models\Message;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MessageRepositoryInterface
{
    public function forHelpRequest(HelpRequest $helpRequest, int $perPage = 20): LengthAwarePaginator;

    public function forApplication(Application $application, int $perPage = 20): LengthAwarePaginator;

    public function create(array $data): Message;

    public function update(Message $message, array $data): Message;

    public function delete(Message $message): void;
}
