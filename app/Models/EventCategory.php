<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * What a clip shows, chosen from a list the administrators maintain.
 *
 * An inactive category can no longer be chosen but stays visible on the clips that have it.
 *
 * @property-read string $name name in the current language
 */
class EventCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name_de',
        'name_en',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function clips(): BelongsToMany
    {
        return $this->belongsToMany(Clip::class);
    }

    protected function name(): Attribute
    {
        return Attribute::get(
            fn (): string => app()->getLocale() === 'de' ? $this->name_de : $this->name_en,
        );
    }
}
