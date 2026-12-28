<?php

declare(strict_types=1);

namespace App\Models;

use App\Enum\Announcement\AudienceEnum;
use App\Enum\Announcement\LevelEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A notice an administrator shows to signed-in users of the portal for a period of time.
 */
class Announcement extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'text_de',
        'text_en',
        'link_url_de',
        'link_url_en',
        'level',
        'audience',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'level' => LevelEnum::class,
        'audience' => AudienceEnum::class,
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    /** Users who hid the notice. */
    public function dismissedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_dismissals')->withTimestamps();
    }

    public function text(string $locale): string
    {
        return $locale === 'de' ? $this->text_de : $this->text_en;
    }

    /** The link of the language, or the other one when only one was entered. */
    public function linkUrl(string $locale): ?string
    {
        return $locale === 'de'
            ? $this->link_url_de ?? $this->link_url_en
            : $this->link_url_en ?? $this->link_url_de;
    }
}
