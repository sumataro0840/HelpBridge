<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HelpRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'requester_id' => $this->requester_id,
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->location,
            'preferred_datetime' => $this->preferred_datetime?->toISOString(),
            'reward' => $this->reward,
            'language' => $this->language,
            'status' => $this->status,
        ];
    }
}
