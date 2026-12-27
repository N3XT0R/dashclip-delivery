<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Shared bearer-token security scheme, scanned into both API documentations.
 */
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    description: 'Paste a raw access token, for example one obtained through the device grant.',
    bearerFormat: 'JWT',
    scheme: 'bearer',
)]
final class BearerAuthScheme
{
}
