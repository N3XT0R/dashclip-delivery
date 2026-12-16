<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Assignments\Pages;

use App\Filament\Admin\Resources\Assignments\AssignmentResource;
use App\Models\Assignment;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewAssignment extends ViewRecord
{
    protected static string $resource = AssignmentResource::class;

    /** Show the same escaped usage evidence as the channel offer details. */
    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('my_offers.usage.heading'))
                ->schema([
                    ViewEntry::make('usage_reference')
                        ->hiddenLabel()
                        ->view('filament.components.assignment-usage-entry')
                        ->viewData(fn (Assignment $record): array => ['assignment' => $record]),
                ]),
        ]);
    }
}
