<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\Exceptions\Assignment\InvalidUsageReferenceException;

final readonly class UsageReferenceValueObject
{
    public ?string $reference;

    public ?string $videoUrl;

    /**
     * Normalize and validate the two independent optional usage fields.
     *
     * Whitespace is trimmed from both fields; empty values become null independently.
     * Limits apply after normalization, and neither field is required when the other is present.
     *
     * @param ?string $reference Free-text usage evidence, at most 255 characters; URLs remain plain text.
     * @param ?string $videoUrl Published video URL, at most 2048 characters; absolute HTTPS with a host,
     *                         without credentials, whitespace or control characters.
     *
     * @throws InvalidUsageReferenceException
     */
    public function __construct(?string $reference, ?string $videoUrl)
    {
        $this->reference = self::normalize($reference);
        $this->videoUrl = self::normalize($videoUrl);

        if (mb_strlen($this->reference ?? '') > 255) {
            throw new InvalidUsageReferenceException('usage_reference', 'my_offers.usage.reference_too_long');
        }

        if (mb_strlen($this->videoUrl ?? '') > 2048) {
            throw new InvalidUsageReferenceException('usage_video_url', 'my_offers.usage.url_too_long');
        }

        if ($this->videoUrl !== null) {
            $parts = parse_url($this->videoUrl);
            if (filter_var($this->videoUrl, FILTER_VALIDATE_URL) === false
                || $parts === false
                || strtolower($parts['scheme'] ?? '') !== 'https'
                || empty($parts['host'])
                || isset($parts['user']) || isset($parts['pass'])
                || preg_match('/[\p{Z}\s\p{Cc}]/u', $this->videoUrl) !== 0) {
                throw new InvalidUsageReferenceException('usage_video_url', 'my_offers.usage.invalid_url');
            }
        }
    }

    private static function normalize(?string $value): ?string
    {
        $value = preg_replace('/^\s+|\s+$/u', '', $value ?? '');

        return $value === '' ? null : $value;
    }
}
