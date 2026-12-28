<?php

declare(strict_types=1);

namespace App\Models\Pivots;

use App\Enum\Channel\InterestEnum;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * One event category a channel prefers or excludes.
 *
 * @property InterestEnum $interest
 */
class ChannelEventCategoryPivot extends Pivot
{
    protected $table = 'channel_event_category';

    public $timestamps = false;

    protected $casts = [
        'channel_id' => 'integer',
        'event_category_id' => 'integer',
        'interest' => InterestEnum::class,
    ];
}
