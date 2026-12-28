<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use App\Notifications\OffersExpiringNotification;

final class OffersExpiringMail extends AbstractLoggedMail
{
    public function __construct(
        public User $user,
        public OffersExpiringNotification $reminder,
    ) {
        $this->subjectLine = trans_choice('mails.offers_expiring.subject', $reminder->count, [
            'count' => $reminder->count,
        ]);
    }

    protected function viewName(): string
    {
        return 'emails.offers-expiring';
    }

    protected function viewData(): array
    {
        return [
            'user' => $this->user,
            'channelName' => $this->reminder->channelName,
            'count' => $this->reminder->count,
            'hours' => $this->reminder->hours,
            'watchlist' => $this->reminder->watchlist,
            'url' => $this->reminder->url,
        ];
    }
}
