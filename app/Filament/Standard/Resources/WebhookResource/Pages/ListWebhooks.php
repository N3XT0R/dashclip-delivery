<?php

declare(strict_types=1);

namespace App\Filament\Standard\Resources\WebhookResource\Pages;

use App\Filament\Standard\Resources\WebhookResource;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListWebhooks extends ListRecords
{
    protected static string $resource = WebhookResource::class;

    public function getSubheading(): string
    {
        return __('webhooks.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modal()
                ->mutateDataUsing(static fn (array $data): array => [
                    ...$data,
                    'team_id' => Filament::getTenant()?->getKey(),
                    'secret' => WebhookResource::newSecret(),
                ]),
        ];
    }
}
