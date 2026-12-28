<?php

declare(strict_types=1);

namespace App\Enum\Announcement;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum LevelEnum: string implements HasLabel, HasColor, HasIcon
{
    case INFO = 'info';
    case WARNING = 'warning';

    public function getLabel(): string
    {
        return __('announcements.levels.' . $this->value);
    }

    public function getColor(): string
    {
        return $this->value;
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::INFO => Heroicon::OutlinedInformationCircle,
            self::WARNING => Heroicon::OutlinedExclamationTriangle,
        };
    }
}
