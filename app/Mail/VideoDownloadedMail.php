<?php

declare(strict_types=1);

namespace App\Mail;

use App\DTO\Notification\DownloadedVideoDto;
use App\Models\User;

final class VideoDownloadedMail extends AbstractLoggedMail
{
    /**
     * @param non-empty-list<DownloadedVideoDto> $downloads
     */
    public function __construct(
        public User $user,
        public array $downloads,
        public ?string $overviewUrl,
    ) {
        $this->subjectLine = trans_choice('mails.video_downloaded.subject', count($downloads), [
            'count' => count($downloads),
        ]);
    }

    protected function viewName(): string
    {
        return 'emails.video-downloaded';
    }

    protected function viewData(): array
    {
        return [
            'user' => $this->user,
            'downloads' => $this->downloads,
            'overviewUrl' => $this->overviewUrl,
        ];
    }
}
