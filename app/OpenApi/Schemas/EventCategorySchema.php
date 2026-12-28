<?php

declare(strict_types=1);

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'EventCategory',
    description: 'What a video shows, from a list the administrators maintain',
    properties: [
        new OA\Property(property: 'slug', type: 'string', example: 'near-miss'),
        new OA\Property(property: 'name_de', type: 'string', example: 'Beinahe-Unfall'),
        new OA\Property(property: 'name_en', type: 'string', example: 'Near miss'),
    ],
)]
final class EventCategorySchema
{
}
