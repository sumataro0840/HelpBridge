<?php

namespace App\Repositories\Eloquent;

use App\Models\HelpRequest;
use App\Models\Application;
use App\Models\Message;
use App\Repositories\Contracts\MessageRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MessageRepository implements MessageRepositoryInterface
{
    public function forHelpRequest(HelpRequest $helpRequest, int $perPage = 20): LengthAwarePaginator
    {
        return $helpRequest->messages()
            ->whereNull('application_id')
            ->with('sender')
            ->oldest()
            ->paginate($perPage);
    }

    public function forApplication(Application $application, int $perPage = 20): LengthAwarePaginator
    {
        return $application->messages()
            ->with('sender')
            ->oldest()
            ->paginate($perPage);
    }

    public function create(array $data): Message
    {
        return Message::create($data);
    }

    public function update(Message $message, array $data): Message
    {
        $message->update($data);

        return $message->refresh();
    }

    public function delete(Message $message): void
    {
        $message->delete();
    }
}
