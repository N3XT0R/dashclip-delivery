<?php

declare(strict_types=1);

namespace App\DTO\Notification;

/**
 * One download as it is reported to the submitter of the video.
 */
final readonly class DownloadedVideoDto
{
    /**
     * @param string $title name of the video as the submitter knows it
     * @param string $channel name of the channel that downloaded it
     * @param string|null $url video history, null when the video has no page the submitter can open
     */
    public function __construct(
        public string $title,
        public string $channel,
        public ?string $url,
    ) {
    }
}
