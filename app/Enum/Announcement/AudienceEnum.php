<?php

declare(strict_types=1);

namespace App\Enum\Announcement;

use Filament\Support\Contracts\HasLabel;

enum AudienceEnum: string implements HasLabel
{
    case ALL = 'all';
    case SUBMITTERS = 'submitters';
    case CHANNEL_OPERATORS = 'channel_operators';

    public function getLabel(): string
    {
        return __('announcements.audiences.' . $this->value);
    }
}
