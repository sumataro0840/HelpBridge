<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserProfileResource extends JsonResource
{
    /**
     * @param  array<string, mixed>  $profile
     */
    public function __construct($resource, private readonly array $profile)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uid' => $this->uid,
            'name' => $this->name,
            'role' => $this->role,
            'bio' => $this->bio,
            'created_at' => $this->created_at?->toISOString(),
            'supported_languages' => $this->profile['supported_languages'],
            'residence_prefecture' => $this->profile['residence_prefecture'],
            'social_links' => $this->profile['social_links'],
            'statistics' => [
                'completed_count' => $this->profile['completed_count'],
                'review_count' => $this->profile['review_count'],
                'average_rating' => $this->profile['average_rating'],
                'public_messages_count' => $this->profile['public_messages_count'],
                'following_count' => $this->profile['following_count'],
                'followers_count' => $this->profile['followers_count'],
            ],
            'permissions' => [
                'edit' => $this->profile['is_self'],
                'follow' => ! $this->profile['is_self'],
                'is_following' => $this->profile['is_following'],
            ],
        ];
    }
}
