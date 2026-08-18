<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurrentUserProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uid' => $this->uid,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'preferred_locale' => $this->preferred_locale,
            'residence_prefecture' => $this->residence_prefecture,
            'languages' => $this->languageList(),
            'bio' => $this->bio,
            'avatar_url' => $this->avatarUrl(),
            'header_url' => $this->headerUrl(),
            'social_links' => $this->publicSocialLinks(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
