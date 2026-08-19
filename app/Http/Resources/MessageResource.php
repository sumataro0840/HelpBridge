<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'help_request_id' => $this->help_request_id,
            'application_id' => $this->application_id,
            'sender_id' => $this->sender_id,
            'body' => $this->body,
            'created_at' => $this->created_at?->toISOString(),
            'sender' => $this->whenLoaded('sender', fn (): array => [
                'id' => $this->sender->id,
                'uid' => $this->sender->uid,
                'name' => $this->sender->name,
            ]),
            'help_request' => $this->whenLoaded('helpRequest', fn (): array => [
                'id' => $this->helpRequest->id,
                'title' => $this->helpRequest->title,
            ]),
            'permissions' => [
                'update' => $request->user()?->can('update', $this->resource) ?? false,
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
            ],
        ];
    }
}
