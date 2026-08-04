<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TweetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'image_url' => $this->image_url,
            'likes_count' => $this->likes_count ?? $this->likes()->count(),
            'liked_by_current_user' => (bool) ($this->liked_by_current_user ?? false),
            'user' => [
                'name' => $this->user?->name,
                'uid' => $this->user?->uid,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
