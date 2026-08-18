<?php

namespace App\Http\Resources;

use App\Models\Review;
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
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'requester' => $this->whenLoaded('requester', fn (): array => [
                'id' => $this->requester->id,
                'uid' => $this->requester->uid,
                'name' => $this->requester->name,
                'role' => $this->requester->role,
                'languages' => $this->requester->languageList(),
                'residence_prefecture' => $this->requester->residence_prefecture,
            ]),
            'matched_application' => $this->whenLoaded('matchedApplication', fn () => $this->matchedApplication ? [
                'id' => $this->matchedApplication->id,
                'helper_id' => $this->matchedApplication->helper_id,
                'status' => $this->matchedApplication->status,
                'helper' => $this->matchedApplication->relationLoaded('helper') && $this->matchedApplication->helper ? [
                    'id' => $this->matchedApplication->helper->id,
                    'uid' => $this->matchedApplication->helper->uid,
                    'name' => $this->matchedApplication->helper->name,
                ] : null,
            ] : null),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'current_user_application' => $this->whenLoaded(
                'applications',
                fn () => $this->applications->isNotEmpty()
                    ? (new ApplicationResource($this->applications->first()))->resolve($request)
                    : null,
            ),
            'permissions' => [
                'update' => $request->user()?->can('update', $this->resource) ?? false,
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
                'complete' => $request->user()?->can('complete', $this->resource) ?? false,
                'apply' => $this->resource->relationLoaded('applications')
                    && ($request->user()?->can('apply', $this->resource) ?? false),
                'view_applications' => $request->user()?->can('viewApplications', $this->resource) ?? false,
                'review' => $this->resource->relationLoaded('reviews')
                    && ($request->user()?->can('create', [Review::class, $this->resource]) ?? false),
            ],
        ];
    }
}
