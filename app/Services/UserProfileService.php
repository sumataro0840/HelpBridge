<?php

namespace App\Services;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

class UserProfileService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        $avatar = $data['avatar'] ?? null;
        $header = $data['header'] ?? null;
        $removeAvatar = (bool) ($data['remove_avatar'] ?? false);
        $removeHeader = (bool) ($data['remove_header'] ?? false);
        unset($data['avatar'], $data['header'], $data['remove_avatar'], $data['remove_header']);

        $data['languages'] = implode(', ', $data['languages'] ?? []);
        $data['social_links'] = collect($data['social_links'] ?? [])
            ->filter(fn (?string $url): bool => filled($url))
            ->all();

        $user->fill($data);

        if ($removeAvatar || $avatar) {
            $this->deleteImage($user->avatar_path);
            $user->avatar_path = $avatar?->store('profiles/avatars', 'public');
        }

        if ($removeHeader || $header) {
            $this->deleteImage($user->header_path);
            $user->header_path = $header?->store('profiles/headers', 'public');
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $user->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function publicProfile(User $user, ?User $viewer = null): array
    {
        $completedAsRequester = HelpRequest::query()
            ->where('requester_id', $user->id)
            ->where('status', HelpRequest::STATUS_COMPLETED)
            ->count();

        $completedAsHelper = Application::query()
            ->where('helper_id', $user->id)
            ->whereHas('helpRequest', fn ($query) => $query->where('status', HelpRequest::STATUS_COMPLETED))
            ->count();

        $reviewCount = $user->receivedReviews()->count();
        $averageRating = $user->receivedReviews()->avg('rating');

        $supportedLanguages = $user->languageList();

        return [
            'completed_count' => $completedAsRequester + $completedAsHelper,
            'review_count' => $reviewCount,
            'average_rating' => $averageRating ? round((float) $averageRating, 1) : null,
            'supported_languages' => $supportedLanguages,
            'supported_languages_text' => implode(', ', $supportedLanguages),
            'residence_prefecture' => $user->residence_prefecture,
            'social_links' => $this->formatSocialLinks($user->publicSocialLinks()),
            'public_messages_count' => $user->messages()->whereNull('application_id')->count(),
            'help_requests_count' => $user->helpRequests()->count(),
            'applications_count' => $user->applications()->count(),
            'tweets_count' => $user->tweets()->count(),
            'received_likes_count' => $user->tweets()->withCount('likes')->get()->sum('likes_count'),
            'following_count' => $user->following()->count(),
            'followers_count' => $user->followers()->count(),
            'is_following' => $viewer ? $viewer->isFollowing($user) : false,
            'is_blocked' => $viewer ? $viewer->hasBlocked($user) : false,
            'is_self' => $viewer ? $viewer->is($user) : false,
        ];
    }

    public function publicMessages(User $user): LengthAwarePaginator
    {
        return Message::query()
            ->where('sender_id', $user->id)
            ->whereNull('application_id')
            ->with('helpRequest')
            ->latest()
            ->paginate(12)
            ->withQueryString();
    }

    public function search(?User $viewer, string $query): LengthAwarePaginator
    {
        $excludedIds = $this->excludedUserIds($viewer);

        return User::query()
            ->when($viewer, fn ($builder) => $builder->whereKeyNot($viewer->id))
            ->when($excludedIds !== [], fn ($builder) => $builder->whereNotIn('id', $excludedIds))
            ->when($query !== '', function ($builder) use ($query): void {
                $builder->where(function ($builder) use ($query): void {
                    $builder->where('name', 'like', "%{$query}%")
                        ->orWhere('uid', 'like', "%{$query}%")
                        ->orWhere('languages', 'like', "%{$query}%")
                        ->orWhere('residence_prefecture', 'like', "%{$query}%");
                });
            })
            ->withCount(['followers', 'following'])
            ->latest()
            ->paginate(12)
            ->withQueryString();
    }

    /**
     * @return Collection<int, User>
     */
    public function recommended(?User $viewer, int $limit = 6): Collection
    {
        $excludedIds = $this->excludedUserIds($viewer);

        return User::query()
            ->when($viewer, fn ($builder) => $builder->whereKeyNot($viewer->id))
            ->when($excludedIds !== [], fn ($builder) => $builder->whereNotIn('id', $excludedIds))
            ->whereNotNull('uid')
            ->withCount(['followers', 'following'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function cannotView(User $viewer, User $user): bool
    {
        return ! $viewer->is($user) && $viewer->hasBlockRelationshipWith($user);
    }

    public function followers(User $viewer, User $user): LengthAwarePaginator
    {
        return $this->relationshipQuery($viewer, $user->followers());
    }

    public function following(User $viewer, User $user): LengthAwarePaginator
    {
        return $this->relationshipQuery($viewer, $user->following());
    }

    public function blockedUsers(User $user): LengthAwarePaginator
    {
        return $user->blockedUsers()
            ->withCount(['followers', 'following'])
            ->latest('user_blocks.created_at')
            ->paginate(20);
    }

    private function relationshipQuery(User $viewer, $relation): LengthAwarePaginator
    {
        $excludedIds = $this->excludedUserIds($viewer);

        return $relation
            ->when($excludedIds !== [], fn ($builder) => $builder->whereNotIn('users.id', $excludedIds))
            ->withCount(['followers', 'following'])
            ->latest('user_follows.created_at')
            ->paginate(20);
    }

    /** @return list<int> */
    private function excludedUserIds(?User $viewer): array
    {
        if (! $viewer) {
            return [];
        }

        return $viewer->blockedUsers()->pluck('users.id')
            ->merge($viewer->blockedByUsers()->pluck('users.id'))
            ->unique()
            ->values()
            ->all();
    }

    private function deleteImage(?string $path): void
    {
        if (filled($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @param  array<string, string>  $socialLinks
     * @return list<array{service: string, label: string, url: string}>
     */
    private function formatSocialLinks(array $socialLinks): array
    {
        $labels = [
            'x' => 'X',
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'linkedin' => 'LinkedIn',
        ];

        return collect($socialLinks)
            ->map(fn (string $url, string $service): array => [
                'service' => $service,
                'label' => $labels[$service] ?? $service,
                'url' => $url,
            ])
            ->values()
            ->all();
    }
}
