<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Assignments\Pages;

use App\Filament\Admin\Resources\Assignments\AssignmentResource;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;

class ViewAssignment extends ViewRecord
{
    protected static string $resource = AssignmentResource::class;

    /** Show the same escaped usage evidence as the channel offer details. */
    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            ViewEntry::make('usage_reference')
                ->label(__('my_offers.usage.heading'))
                ->view('filament.components.assignment-usage-reference'),
        ]);
    }
}
