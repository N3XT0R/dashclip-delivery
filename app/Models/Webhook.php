<?php

declare(strict_types=1);

namespace App\Models;

use App\Enum\Webhook\WebhookEventEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An endpoint of a team that receives signed event notifications about the team's own videos.
 *
 * @property string $url
 * @property string $secret
 * @property list<string> $events
 * @property bool $is_active
 */
class Webhook extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'url',
        'secret',
        'events',
        'is_active',
    ];

    protected $hidden = [
        'secret',
    ];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'events' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function latestDelivery(): HasOne
    {
        return $this->hasOne(WebhookDelivery::class)->latestOfMany();
    }

    /**
     * Whether the endpoint wants this event; the test event always goes through.
     *
     * @param WebhookEventEnum $event the event to check
     * @return bool
     */
    public function isSubscribedTo(WebhookEventEnum $event): bool
    {
        return $event === WebhookEventEnum::TEST || in_array($event->value, $this->events ?? [], true);
    }
}
