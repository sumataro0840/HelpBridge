<?php

namespace App\Http\Resources;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'help_request_id' => $this->help_request_id,
            'helper_id' => $this->helper_id,
            'comment' => $this->comment,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'helper' => $this->whenLoaded('helper', fn (): array => [
                'id' => $this->helper->id,
                'uid' => $this->helper->uid,
                'name' => $this->helper->name,
                'languages' => $this->helper->languageList(),
            ]),
            'permissions' => [
                'accept' => $request->user()?->can('accept', $this->resource) ?? false,
                'view_messages' => $request->user()?->can('viewAny', [Message::class, $this->resource]) ?? false,
            ],
        ];
    }
}
