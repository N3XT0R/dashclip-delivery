<?php

declare(strict_types=1);

namespace App\Models;

use App\Enum\ProcessingStatusEnum;
use App\Enum\Video\DeliveredVersionEnum;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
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
        'censor_requested',
        'source_path',
        'delivered_version',
        'version_switched_at',
        'delivery_revision',
    ];
    protected $casts = [
        'meta' => 'array',
        'delivery_revision' => 'integer',
        'censor_requested' => 'boolean',
        'delivered_version' => DeliveredVersionEnum::class,
        'version_switched_at' => 'datetime',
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

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Whether the file that is handed out had its number plates blurred, which is the case once
     * the untouched original was put aside.
     * @return bool
     */
    public function hasBlurredPlates(): bool
    {
        return $this->getAttribute('delivered_version') === DeliveredVersionEnum::BLURRED;
    }

    /**
     * Whether both the untouched original and the blurred copy are there, so the submitter can
     * choose between them.
     * @return bool
     */
    public function hasBothVersions(): bool
    {
        return $this->getAttribute('source_path') !== null;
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

    /**
     * Files owned by this video on its disk, including the retained original when present.
     * @return list<string>
     */
    public function storedFilePaths(): array
    {
        return array_values(array_unique(array_filter([$this->path, $this->source_path])));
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
