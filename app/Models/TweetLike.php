<?php

namespace App\Models;

use Database\Factories\TweetLikeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TweetLike extends Model
{
    /** @use HasFactory<TweetLikeFactory> */
    use HasFactory;

    protected $fillable = [
        'tweet_id',
        'user_id',
    ];

    public function tweet(): BelongsTo
    {
        return $this->belongsTo(Tweet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
