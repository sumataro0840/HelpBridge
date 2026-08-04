<?php

namespace App\Models;

use Database\Factories\HelpRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HelpRequest extends Model
{
    /** @use HasFactory<HelpRequestFactory> */
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_MATCHED = 'matched';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'requester_id',
        'title',
        'description',
        'location',
        'preferred_datetime',
        'reward',
        'language',
        'status',
        'matched_application_id',
    ];

    protected function casts(): array
    {
        return [
            'preferred_datetime' => 'datetime',
            'reward' => 'integer',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function matchedApplication(): BelongsTo
    {
        return $this->belongsTo(Application::class, 'matched_application_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeSearch(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['location'] ?? null, fn (Builder $query, string $location) => $query->where('location', 'like', "%{$location}%"))
            ->when($filters['language'] ?? null, fn (Builder $query, string $language) => $query->where('language', $language))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
    }
}
