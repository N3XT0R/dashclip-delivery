<?php

declare(strict_types=1);

namespace App\DTO\Zip;

/**
 * Top-level entries of a ZIP archive, read without extracting it.
 *
 * Only safe entries directly in the archive root are listed, because only
 * those end up next to each other in the upload folder after extraction.
 */
final readonly class ZipArchiveContentsDto
{
    /**
     * @param list<string> $fileNames names of all top-level files
     * @param array<string, string> $csvContents contents of the top-level CSV/TXT files, keyed by name
     */
    public function __construct(
        public array $fileNames = [],
        public array $csvContents = [],
    ) {
    }
}
