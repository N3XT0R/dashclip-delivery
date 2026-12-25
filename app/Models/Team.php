<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Pivots\ChannelTeamPivot;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class Team extends Model
{
    use Notifiable;
    use HasFactory;

    protected $fillable = [
        'name',
        'display_name',
        'use_shared_name',
        'slug',
        'owner_id',
        'is_personal',
    ];

    /** A team is a shared one unless it is created together with the account. */
    protected $attributes = [
        'is_personal' => false,
    ];

    protected $casts = [
        'owner_id' => 'int',
        'use_shared_name' => 'bool',
        'is_personal' => 'bool',
    ];

    protected function scopeIsOwnTeam(Builder $query, User $user): Builder
    {
        return $query->where('owner_id', $user->getKey())->where('is_personal', true);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

    /**
     * The name channels see for uploads of this team's members, or null when every member keeps
     * their own name.
     *
     * @return string|null
     */
    public function sharedSubmitterName(): ?string
    {
        $name = trim((string) $this->display_name);

        return $this->use_shared_name !== false && $name !== '' ? $name : null;
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'team_user'
        )->withTimestamps();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The channels assigned to this team.
     * @return BelongsToMany<Channel>
     */
    public function assignedChannels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class)
            ->withPivot(['quota'])
            ->isActive()
            ->withTimestamps();
    }

    /**
     * The channel assignments of this team, including channels that are currently paused.
     * @return HasMany<ChannelTeamPivot>
     */
    public function webhooks(): HasMany
    {
        return $this->hasMany(Webhook::class);
    }

    public function channelAssignments(): HasMany
    {
        return $this->hasMany(ChannelTeamPivot::class);
    }
}
