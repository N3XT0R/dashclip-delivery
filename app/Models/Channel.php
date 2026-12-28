<?php

declare(strict_types=1);

namespace App\Models;

use App\Builders\ChannelBuilder;
use App\Enum\Channel\InterestEnum;
use App\Models\Pivots\ChannelUserPivot;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[UseEloquentBuilder(ChannelBuilder::class)]
class Channel extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'name',
        'creator_name',
        'email',
        'youtube_name',
        'logo_path',
        'weight',
        'weekly_quota',
        'is_video_reception_paused',
        'reception_pause_starts_at',
        'reception_pause_ends_at',
        'approved_at',
        'show_on_homepage',
        'min_clip_seconds',
        'max_clip_seconds',
    ];

    protected $casts = [
        'min_clip_seconds' => 'integer',
        'max_clip_seconds' => 'integer',
        'show_on_homepage' => 'boolean',
        'is_video_reception_paused' => 'boolean',
        'reception_pause_starts_at' => 'datetime',
        'reception_pause_ends_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    protected $attributes = [
        'show_on_homepage' => true,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'id',
                'name',
                'show_on_homepage',
                'logo_path',
            ]);
    }

    /** The start is inclusive. At the end only an indefinite pause can still block reception. */
    public function isReceptionPaused(): bool
    {
        $now = now();

        return $this->is_video_reception_paused
            || ($this->reception_pause_starts_at?->lte($now) && $this->reception_pause_ends_at?->gt($now));
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function videoBlocks(): HasMany
    {
        return $this->hasMany(ChannelVideoBlock::class);
    }

    public function activeVideoBlocks(): HasMany
    {
        return $this->videoBlocks()->where('until', '>', now());
    }

    public function blockedVideos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'channel_video_blocks')
            ->withPivot('until');
    }

    /** Event categories the channel would like to be offered first. */
    public function preferredCategories(): BelongsToMany
    {
        return $this->categoriesOfInterest(InterestEnum::PREFERRED);
    }

    /** Event categories the channel does not want to be offered. */
    public function excludedCategories(): BelongsToMany
    {
        return $this->categoriesOfInterest(InterestEnum::EXCLUDED);
    }

    private function categoriesOfInterest(InterestEnum $interest): BelongsToMany
    {
        return $this->belongsToMany(EventCategory::class, 'channel_event_category')
            ->withPivotValue('interest', $interest->value);
    }

    public function assignedTeams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'channel_team')
            ->withPivot(['quota'])
            ->withTimestamps();
    }

    public function channelUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'channel_user')
            ->using(ChannelUserPivot::class)
            ->withPivot(['is_user_verified'])
            ->withTimestamps();
    }

    public function config(): HasMany
    {
        return $this->hasMany(ChannelConfig::class);
    }
}
