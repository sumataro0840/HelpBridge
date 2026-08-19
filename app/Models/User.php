<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const LANGUAGE_OPTIONS = [
        '日本語',
        '英語',
        '簡体字中国語',
        '韓国語',
        'ベトナム語',
        'フィリピン語',
        'ネパール語',
        'インドネシア語',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'uid',
        'email',
        'password',
        'role',
        'preferred_locale',
        'residence_prefecture',
        'languages',
        'bio',
        'avatar_path',
        'header_path',
        'social_links',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'social_links' => 'array',
        ];
    }

    public function isRequester(): bool
    {
        return $this->role === 'requester';
    }

    public function getRouteKeyName(): string
    {
        return 'uid';
    }

    public function isHelper(): bool
    {
        return $this->role === 'helper';
    }

    /**
     * @return list<string>
     */
    public function languageList(): array
    {
        if (blank($this->languages)) {
            return [];
        }

        return collect(explode(',', $this->languages))
            ->map(fn (string $language): string => trim($language))
            ->filter()
            ->values()
            ->all();
    }

    public function helpRequests(): HasMany
    {
        return $this->hasMany(HelpRequest::class, 'requester_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'helper_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    public function writtenReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function tweets(): HasMany
    {
        return $this->hasMany(Tweet::class);
    }

    public function tweetLikes(): HasMany
    {
        return $this->hasMany(TweetLike::class);
    }

    public function likedTweets(): BelongsToMany
    {
        return $this->belongsToMany(Tweet::class, 'tweet_likes')->withTimestamps();
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'following_id')->withTimestamps();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follows', 'following_id', 'follower_id')->withTimestamps();
    }

    public function followingUsers(): HasMany
    {
        return $this->hasMany(UserFollow::class, 'follower_id');
    }

    public function followerUsers(): HasMany
    {
        return $this->hasMany(UserFollow::class, 'following_id');
    }

    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_blocks', 'blocker_id', 'blocked_id')->withTimestamps();
    }

    public function blockedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_blocks', 'blocked_id', 'blocker_id')->withTimestamps();
    }

    public function reportsMade(): HasMany
    {
        return $this->hasMany(UserReport::class, 'reporter_id');
    }

    public function reportsReceived(): HasMany
    {
        return $this->hasMany(UserReport::class, 'reported_user_id');
    }

    public function isFollowing(User $user): bool
    {
        return $this->following()->whereKey($user->id)->exists();
    }

    public function hasBlocked(User $user): bool
    {
        return $this->blockedUsers()->whereKey($user->id)->exists();
    }

    public function hasBlockRelationshipWith(User $user): bool
    {
        return $this->hasBlocked($user) || $user->hasBlocked($this);
    }

    public function avatarUrl(): ?string
    {
        return $this->profileImageUrl($this->avatar_path);
    }

    public function headerUrl(): ?string
    {
        return $this->profileImageUrl($this->header_path);
    }

    /**
     * @return array<string, string>
     */
    public function publicSocialLinks(): array
    {
        return collect($this->social_links ?? [])
            ->filter(fn ($url): bool => is_string($url) && filled($url))
            ->map(fn (string $url): string => $url)
            ->all();
    }

    private function profileImageUrl(?string $path): ?string
    {
        return filled($path) ? url(Storage::disk('public')->url($path)) : null;
    }
}
