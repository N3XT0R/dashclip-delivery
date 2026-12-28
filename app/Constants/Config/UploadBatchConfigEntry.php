<?php

declare(strict_types=1);

namespace App\Constants\Config;

/**
 * Limits for uploading several videos at once.
 */
final readonly class UploadBatchConfigEntry
{
    public const string MAX_FILES = 'upload_batch_max_files';
    public const string MAX_MEGABYTES = 'upload_batch_max_megabytes';

    public const int DEFAULT_MAX_FILES = 10;
    public const int DEFAULT_MAX_MEGABYTES = 5000;
}
