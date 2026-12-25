<?php

declare(strict_types=1);

namespace App\Models;

use App\Enum\Offer\OfferReturnReasonEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One return of an offer by its channel, with the optional reason. Kept apart from the channel's
 * private note on the offer.
 */
class OfferReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'channel_id',
        'offer_round',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'offer_round' => 'integer',
            'reason' => OfferReturnReasonEnum::class,
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }
}
