<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An internal comment and/or rating of an offer by a member of the channel team. Only people with
 * access to the channel see it.
 */
class OfferTeamNote extends Model
{
    use HasFactory;

    public const int MIN_RATING = 1;
    public const int MAX_RATING = 5;
    public const int MAX_BODY_LENGTH = 2000;

    protected $fillable = [
        'assignment_id',
        'channel_id',
        'user_id',
        'body',
        'rating',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
