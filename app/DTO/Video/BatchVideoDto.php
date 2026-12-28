<?php

declare(strict_types=1);

namespace App\DTO\Video;

use Illuminate\Http\UploadedFile;

/**
 * One video of a multiple upload with the details that apply to it.
 */
final readonly class BatchVideoDto
{
    public function __construct(
        public UploadedFile $file,
        public int $startSec,
        public int $endSec,
        public ?string $note = null,
        public ?string $bundleKey = null,
        public ?string $role = null,
        public int|string|null $preferredChannelId = null,
    ) {
    }
}
