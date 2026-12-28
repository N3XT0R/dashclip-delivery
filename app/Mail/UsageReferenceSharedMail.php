<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use App\Notifications\UsageReferenceSharedNotification;

final class UsageReferenceSharedMail extends AbstractLoggedMail
{
    public function __construct(
        public User $user,
        public UsageReferenceSharedNotification $usage,
    ) {
        $this->subjectLine = __('mails.usage_shared.subject');
    }

    protected function viewName(): string
    {
        return 'emails.usage-shared';
    }

    protected function viewData(): array
    {
        return [
            'user' => $this->user,
            'title' => $this->usage->title,
            'channelName' => $this->usage->channelName,
            'reference' => $this->usage->reference,
            'videoUrl' => $this->usage->videoUrl,
            'historyUrl' => $this->usage->historyUrl,
        ];
    }
}
