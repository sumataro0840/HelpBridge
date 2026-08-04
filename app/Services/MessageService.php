<?php

namespace App\Services;

use App\Models\HelpRequest;
use App\Models\Application;
use App\Models\Message;
use App\Models\User;
use App\Repositories\Contracts\MessageRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class MessageService
{
    public function __construct(private readonly MessageRepositoryInterface $messages)
    {
    }

    public function forHelpRequest(HelpRequest $helpRequest): LengthAwarePaginator
    {
        return $this->messages->forHelpRequest($helpRequest);
    }

    public function forApplication(Application $application): LengthAwarePaginator
    {
        return $this->messages->forApplication($application);
    }

    public function create(HelpRequest $helpRequest, User $sender, array $data): Message
    {
        $message = $this->messages->create([
            'help_request_id' => $helpRequest->id,
            'sender_id' => $sender->id,
            'body' => $data['body'],
        ]);

        Log::info('Message created.', ['message_id' => $message->id, 'help_request_id' => $helpRequest->id]);

        return $message;
    }

    public function createForApplication(Application $application, User $sender, array $data): Message
    {
        $message = $this->messages->create([
            'help_request_id' => $application->help_request_id,
            'application_id' => $application->id,
            'sender_id' => $sender->id,
            'body' => $data['body'],
        ]);

        Log::info('Application message created.', ['message_id' => $message->id, 'application_id' => $application->id]);

        return $message;
    }

    public function update(Message $message, array $data): Message
    {
        return $this->messages->update($message, $data);
    }

    public function delete(Message $message): void
    {
        $this->messages->delete($message);
    }
}
