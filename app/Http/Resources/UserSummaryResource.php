<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uid' => $this->uid,
            'name' => $this->name,
            'role' => $this->role,
            'bio' => $this->bio,
            'avatar_url' => $this->avatarUrl(),
            'header_url' => $this->headerUrl(),
            'languages' => $this->languageList(),
            'residence_prefecture' => $this->residence_prefecture,
            'followers_count' => $this->whenCounted('followers'),
            'following_count' => $this->whenCounted('following'),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
