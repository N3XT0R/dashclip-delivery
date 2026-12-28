<?php

declare(strict_types=1);

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Upload',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'original_name', type: 'string'),
        new OA\Property(property: 'length', description: 'Size of the whole file in bytes', type: 'integer'),
        new OA\Property(property: 'offset', description: 'Bytes stored so far', type: 'integer'),
        new OA\Property(
            property: 'video_id',
            description: 'The created video once every byte has arrived',
            type: 'integer',
            nullable: true,
        ),
        new OA\Property(property: 'expires_at', type: 'string', format: 'date-time'),
    ],
)]
final class UploadSchema
{
}
