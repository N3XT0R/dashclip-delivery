<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\EventCategory;
use Database\Seeders\Concerns\GrantsModelPermissions;
use Illuminate\Database\Seeder;

/**
 * The categories a new installation starts with. Existing entries are left untouched, so changes
 * by administrators survive another run.
 */
class EventCategorySeeder extends Seeder
{
    use GrantsModelPermissions;

    private const array CATEGORIES = [
        'near-miss' => ['Beinahe-Unfall', 'Near miss'],
        'accident' => ['Unfall', 'Accident'],
        'right-of-way' => ['Vorfahrt missachtet', 'Right of way ignored'],
        'risky-overtaking' => ['Riskantes Überholen', 'Risky overtaking'],
        'tailgating' => ['Drängeln', 'Tailgating'],
        'wildlife' => ['Wildwechsel', 'Wildlife'],
        'severe-weather' => ['Unwetter', 'Severe weather'],
        'curious' => ['Kurioses', 'Curious moment'],
    ];

    public function run(): void
    {
        $position = 0;
        foreach (self::CATEGORIES as $slug => [$german, $english]) {
            $position += 10;
            EventCategory::query()->firstOrCreate(
                ['slug' => $slug],
                ['name_de' => $german, 'name_en' => $english, 'sort_order' => $position],
            );
        }

        $this->grantModelPermissions(
            ['EventCategory'],
            ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
        );
    }
}
