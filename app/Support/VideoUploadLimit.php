<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Size limit and file types for submitted videos, shared by the panel and every way into the API.
 */
final class VideoUploadLimit
{
    /** @var list<string> */
    public const array MIME_TYPES = ['video/mp4', 'video/quicktime', 'video/x-matroska'];

    private const string FALLBACK_RULE = 'max:2048000';

    /**
     * The size rule of the panel upload, or the default of the upload component when none is configured.
     */
    public static function rule(): string
    {
        return collect(config('livewire.temporary_file_upload.rules', []))
            ->first(static fn (mixed $rule): bool => is_string($rule) && str_starts_with($rule, 'max:'))
            ?? self::FALLBACK_RULE;
    }

    public static function bytes(): int
    {
        return (int) substr(self::rule(), strlen('max:')) * 1024;
    }
}
