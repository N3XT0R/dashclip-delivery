<?php

declare(strict_types=1);

namespace App\Models;

use App\Enum\Help\HelpPageEnum;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A help article or release article linked on one or more portal pages.
 */
class HelpLink extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'title_de',
        'title_en',
        'url_de',
        'url_en',
        'pages',
        'new_until',
    ];

    protected function casts(): array
    {
        return [
            'pages' => AsEnumCollection::of(HelpPageEnum::class),
            'new_until' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['title_de', 'url_de', 'url_en', 'new_until'])->logOnlyDirty();
    }

    /** Users who hid the "new" hint of this link. */
    public function dismissedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'help_link_dismissals')->withTimestamps();
    }

    public function title(string $locale): string
    {
        return $locale === 'de' ? $this->title_de : $this->title_en;
    }

    public function url(string $locale): string
    {
        return $locale === 'de' ? $this->url_de : $this->url_en;
    }

    public function isNew(): bool
    {
        return $this->new_until?->isFuture() ?? false;
    }
}
