<?php

declare(strict_types=1);

namespace App\Constants\Config;

/**
 * Thresholds of the quality hints in the upload form; 0 switches a hint off.
 */
final readonly class UploadHintConfigEntry
{
    public const string MIN_SECONDS = 'upload_hint_min_seconds';
    public const string MAX_SECONDS = 'upload_hint_max_seconds';
    public const string MIN_RESOLUTION = 'upload_hint_min_resolution';

    public const int DEFAULT_MIN_SECONDS = 5;
    public const int DEFAULT_MAX_SECONDS = 180;
    public const int DEFAULT_MIN_RESOLUTION = 720;
}
