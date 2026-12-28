<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\HelpLinks\Pages;

use App\Filament\Admin\Resources\HelpLinks\HelpLinkResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHelpLink extends CreateRecord
{
    protected static string $resource = HelpLinkResource::class;
}
