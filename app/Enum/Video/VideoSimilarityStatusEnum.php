<?php

declare(strict_types=1);

namespace App\Enum\Video;

/**
 * Review state of a possible duplicate. A match never deletes or rejects a video by itself.
 */
enum VideoSimilarityStatusEnum: string
{
    case OPEN = 'open';
    case CONFIRMED = 'confirmed';
    case DISMISSED = 'dismissed';

    public function label(): string
    {
        return __('video_similarity.status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::OPEN => 'warning',
            self::CONFIRMED => 'danger',
            self::DISMISSED => 'gray',
        };
    }
}
