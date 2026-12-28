<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\HelpLinks\Pages;

use App\Filament\Admin\Resources\HelpLinks\HelpLinkResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHelpLink extends EditRecord
{
    protected static string $resource = HelpLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
