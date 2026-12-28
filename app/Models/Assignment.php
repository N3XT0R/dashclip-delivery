<?php

declare(strict_types=1);

namespace App\Models;

use App\Builders\AssignmentBuilder;
use App\Constants\Config\DefaultConfigEntry;
use App\Enum\StatusEnum;
use App\Facades\Cfg;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[UseEloquentBuilder(AssignmentBuilder::class)]
class Assignment extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'video_id',
        'channel_id',
        'batch_id',
        'status',
        'offer_round',
        'expires_at',
        'last_notified_at',
        'download_token',
        'note',
        'via_preferred_channel',
    ];
    protected $casts = [
        'offer_round' => 'integer',
        'expires_at' => 'datetime',
        'last_notified_at' => 'datetime',
        'via_preferred_channel' => 'boolean',
        'usage_shared_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'id',
                'video_id',
                'channel_id',
                'batch_id',
                'status',
                'offer_round',
                'expires_at',
                'via_preferred_channel',
            ]);
    }


    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /**
     * The video including a deleted one, for history views; offer logic keeps using video().
     * @return BelongsTo<Video, $this>
     */
    public function videoWithTrashed(): BelongsTo
    {
        return $this->belongsTo(Video::class, 'video_id')->withTrashed();
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class);
    }

    /**
     * The most recent download of this assignment.
     * @return HasOne<Download, $this>
     */
    /**
     * The channel's watchlist mark of this offer, if any.
     */
    public function watchlistEntry(): HasOne
    {
        return $this->hasOne(OfferWatchlistEntry::class);
    }

    public function teamNotes(): HasMany
    {
        return $this->hasMany(OfferTeamNote::class);
    }

    public function latestDownload(): HasOne
    {
        return $this->hasOne(Download::class)->latestOfMany('downloaded_at');
    }

    /**
     * Set the expiration date for the assignment.
     * @param int|null $ttlDays
     * @return void
     */
    public function setExpiresAt(?int $ttlDays = null): void
    {
        if (null === $ttlDays) {
            $ttlDays = (int)Cfg::get(DefaultConfigEntry::EXPIRE_AFTER_DAYS, 'default', 6);
        }

        $expiry = $this->expires_at
            ? min($this->expires_at, now()->addDays($ttlDays)->endOfDay())
            : now()->addDays($ttlDays)->endOfDay();
        $this->setAttribute('expires_at', $expiry);
    }

    /**
     * Mark the assignment as notified.
     * @return void
     */
    public function setNotified(): void
    {
        $this->setAttribute('status', StatusEnum::NOTIFIED->value);
        $this->setAttribute('last_notified_at', now());
    }
}
