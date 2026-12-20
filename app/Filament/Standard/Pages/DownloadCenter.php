<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages;

use App\Enum\OfferExportFormatEnum;
use App\Filament\Standard\Pages\MyOffers\Table\OfferExportActionConfigurator;
use App\Repository\OfferDownloadRepository;
use App\Services\OfferDownloadCenterService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use UnitEnum;

final class DownloadCenter extends AbstractChannelOwnerPage implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;
    protected static ?int $navigationSort = 11;

    public static function getNavigationLabel(): string
    {
        return __('download_center.title');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('nav.channel_owner');
    }

    public function getTitle(): string
    {
        return self::getNavigationLabel();
    }

    /** Embed the current operator's ZIP requests below the page heading. */
    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    /** Scope every row and action to both the creator and the currently verified channel. */
    public function table(Table $table): Table
    {
        $downloads = app(OfferDownloadRepository::class);
        $center = app(OfferDownloadCenterService::class);

        return $table
            ->query(fn (): Builder => $downloads->forChannel(
                Filament::auth()->user(),
                $this->getCurrentChannelOnlyIfHaveAccess(),
            ))
            ->heading(__('download_center.heading'))
            ->description(__('download_center.retention'))
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->emptyStateHeading(__('download_center.empty'))
            ->columns([
                TextColumn::make('file_name')
                    ->label(__('download_center.archive'))
                    ->wrap(),
                TextColumn::make('created_at')
                    ->label(__('download_center.created'))
                    ->dateTime('d.m.Y, H:i')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('download_center.status'))
                    ->state(fn (Export $record): string => $center->status($record))
                    ->formatStateUsing(fn (string $state): string => __('download_center.states.' . $state))
                    ->description(fn (string $state): string => __('download_center.hints.' . $state))
                    ->badge(),
                TextColumn::make('successful_rows')
                    ->label(__('download_center.packed'))
                    ->state(fn (Export $record): ?int => $record->completed_at ? $record->successful_rows : null)
                    ->placeholder('–'),
                TextColumn::make('skipped')
                    ->label(__('download_center.skipped'))
                    ->state(fn (Export $record): ?int => $record->completed_at ? $record->getFailedRowsCount() : null)
                    ->placeholder('–'),
                TextColumn::make('expires_at')
                    ->label(__('download_center.expires'))
                    ->state(fn (Export $record): Carbon => $record->created_at->copy()->addDay())
                    ->dateTime('d.m.Y, H:i'),
            ])
            ->recordActions([
                Action::make('contents')
                    ->label(__('download_center.contents'))
                    ->visible(fn (Export $record): bool => $center->canDownload($record))
                    ->schema(fn (Export $record): array => $this->contents($center, $record))
                    ->modalSubmitAction(false),
                Action::make('download')
                    ->label(__('my_offers.export.download'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (Export $record): bool => $center->canDownload($record))
                    ->url(fn (Export $record): string => OfferExportFormatEnum::downloadPath(
                        $record,
                        Filament::getCurrentPanel()->getAuthGuard(),
                    )),
                $this->retryAction($downloads, $center),
            ]);
    }

    /**
     * @return list<TextEntry>
     */
    private function contents(OfferDownloadCenterService $center, Export $export): array
    {
        $contents = $center->contents($export);

        return [
            TextEntry::make('packed')
                ->label(__('download_center.packed'))
                ->state($contents['packed'])
                ->listWithLineBreaks(),
            TextEntry::make('skipped')
                ->label(__('download_center.skipped'))
                ->state($contents['skipped'])
                ->listWithLineBreaks()
                ->placeholder('–'),
        ];
    }

    private function retryAction(OfferDownloadRepository $downloads, OfferDownloadCenterService $center): ExportAction
    {
        return app(OfferExportActionConfigurator::class)->configure(ExportAction::make('retry'))
            ->label(__('download_center.retry'))
            ->modalHeading(__('download_center.retry'))
            ->modalDescription(__('download_center.confirm'))
            ->visible(fn (Export $record): bool => in_array($center->status($record), ['failed', 'expired'], true)
                && filled($record->offer_assignment_ids))
            ->modifyQueryUsing(function (Export $record, ExportAction $action) use ($downloads): Builder {
                $channel = $this->getCurrentChannelOnlyIfHaveAccess();
                abort_unless($channel && (int)$record->offer_channel_id === $channel->getKey(), 403);

                $query = $downloads->retryQuery($record, $channel);
                if ($query === null) {
                    Notification::make()->title(__('download_center.unavailable'))->warning()->send();
                    $action->halt();
                }

                return $query;
            });
    }
}
