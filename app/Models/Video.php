<?php

declare(strict_types=1);

namespace App\Models;

use App\Enum\ProcessingStatusEnum;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Video extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'hash',
        'ext',
        'bytes',
        'path',
        'meta',
        'original_name',
        'disk',
        'team_id',
        'processing_status',
    ];
    protected $casts = [
        'meta' => 'array',
        'processing_status' => ProcessingStatusEnum::class,
    ];

    protected array $append = [
        'human_readable_size',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'id',
                'hash',
                'original_name',
                'disk',
                'path',
            ]);
    }


    public function scopeHasUsersClips(Builder $query, User $user): Builder
    {
        return $query->whereHas('clips', function ($q) use ($user) {
            $q->where('user_id', $user->getKey());
        });
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /** The one resubmission after the distribution had ended, if the submitter made it. */
    public function resubmission(): HasOne
    {
        return $this->hasOne(VideoResubmission::class);
    }

    public function clips(): HasMany
    {
        return $this->hasMany(Clip::class);
    }

    /**
     * Clips including the ones soft-deleted together with the video, for history views.
     * @return HasMany<Clip, $this>
     */
    public function clipsWithTrashed(): HasMany
    {
        return $this->hasMany(Clip::class)->withTrashed();
    }

    /**
     * The event categories of all clips, each one once and in the order set by the administrators.
     *
     * @return Collection<int, EventCategory>
     */
    public function shownCategories(): Collection
    {
        return $this->clipsWithTrashed
            ->flatMap(static fn (Clip $clip): Collection => $clip->categories)
            ->unique(static fn (EventCategory $category): int => (int) $category->getKey())
            ->sortBy('sort_order')
            ->values();
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Only videos whose files are still stored; a deleted video keeps them until the purge run.
     * @param Builder<Video> $query
     * @return Builder<Video>
     */
    public function scopeWhereStoresItsFiles(Builder $query): Builder
    {
        return $query->where(static function (Builder $inner): void {
            $inner->whereNull('processing_status')
                ->orWhere('processing_status', '!=', ProcessingStatusEnum::Deleted->value);
        });
    }

    public function getDisk(): Filesystem
    {
        return Storage::disk($this->getAttribute('disk'));
    }

    protected function humanReadableSize(): Attribute
    {
        return Attribute::make(get: function () {
            $bytes = $this->getAttribute('bytes');
            if ($bytes === null) {
                return null;
            }

            return Number::fileSize($bytes);
        });
    }

    public function assignmentWithNote(): HasOne
    {
        return $this->hasOne(Assignment::class)
            ->whereNotNull('note')
            ->orderBy('updated_at', 'desc');
    }
}
