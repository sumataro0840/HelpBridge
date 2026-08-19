<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'help_request_id' => $this->help_request_id,
            'reviewer_id' => $this->reviewer_id,
            'reviewee_id' => $this->reviewee_id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'created_at' => $this->created_at?->toISOString(),
            'reviewer' => $this->whenLoaded('reviewer', fn (): array => [
                'id' => $this->reviewer->id,
                'uid' => $this->reviewer->uid,
                'name' => $this->reviewer->name,
            ]),
            'reviewee' => $this->whenLoaded('reviewee', fn (): array => [
                'id' => $this->reviewee->id,
                'uid' => $this->reviewee->uid,
                'name' => $this->reviewee->name,
            ]),
            'permissions' => [
                'update' => $request->user()?->can('update', $this->resource) ?? false,
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
            ],
        ];
    }
}
