<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Exceptions\IO\FileNotFoundException;
use App\DTO\Zip\ZipArchiveContentsDto;
use App\Services\Zip\Dto\UnzipStats;

interface UnzipServiceInterface
{
    /**
     * Unzip all .zip files found directly under the given directory.
     * Returns a stats DTO with per-archive results.
     *
     * @throws \InvalidArgumentException if the directory does not exist or is not readable
     */
    public function unzipDirectory(string $directory): UnzipStats;

    /**
     * Extract a single ZIP archive into $absoluteTargetDir, then delete the archive.
     * Returns true on success, false if the archive cannot be opened, extracted, or contains no safe entries.
     *
     * @throws FileNotFoundException if $absoluteZipPath does not exist
     */
    public function extractSingle(string $absoluteZipPath, string $absoluteTargetDir): bool;

    /**
     * Read the top-level files of a ZIP archive without extracting it, including the contents of its CSV/TXT files.
     * Returns empty contents when the archive cannot be opened.
     *
     * @throws FileNotFoundException if $absoluteZipPath does not exist
     */
    public function readTopLevelContents(string $absoluteZipPath): ZipArchiveContentsDto;
}
