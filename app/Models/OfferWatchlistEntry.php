<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An offer that its channel put on the watchlist. The offer belongs to one channel, so the whole
 * channel team shares the entry; the user only records who marked it.
 */
class OfferWatchlistEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'user_id',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
