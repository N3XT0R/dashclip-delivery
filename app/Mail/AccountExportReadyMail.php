<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use App\Services\Account\AccountExportFileService;

final class AccountExportReadyMail extends AbstractLoggedMail
{
    public function __construct(
        public User $user,
        public string $url,
    ) {
        $this->subjectLine = __('mails.account_export_ready.subject');
    }

    protected function viewName(): string
    {
        return 'emails.account-export-ready';
    }

    protected function viewData(): array
    {
        return [
            'user' => $this->user,
            'url' => $this->url,
            'hours' => AccountExportFileService::LIFETIME_HOURS,
        ];
    }
}
