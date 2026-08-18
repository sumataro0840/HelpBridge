<?php

namespace App\Services;

use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class UserProfileService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        $data['languages'] = implode(', ', $data['languages'] ?? []);
        $data['social_links'] = collect($data['social_links'] ?? [])
            ->filter(fn (?string $url): bool => filled($url))
            ->all();

        $user->fill($data);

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
            'following_count' => $user->following()->count(),
            'followers_count' => $user->followers()->count(),
            'is_following' => $viewer ? $viewer->isFollowing($user) : false,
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
        return User::query()
            ->when($viewer, fn ($builder) => $builder->whereKeyNot($viewer->id))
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
        return User::query()
            ->when($viewer, fn ($builder) => $builder->whereKeyNot($viewer->id))
            ->whereNotNull('uid')
            ->withCount(['followers', 'following'])
            ->latest()
            ->limit($limit)
            ->get();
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
