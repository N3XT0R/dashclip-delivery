<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\MyOffers\Table;

use App\Application\Assignment\ToggleOfferWatchlist;
use App\Application\Assignment\UpdateAssignmentNote;
use App\Enum\Offer\OfferReturnReasonEnum;
use App\Enum\ProcessingStatusEnum;
use App\Filament\Standard\Pages\MyOffers;
use App\Models\Assignment;
use App\Services\AssignmentService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;

final readonly class Actions
{
    /**
     * Tabs on which an offer can still be returned or its note changed.
     */
    private const array OFFER_CHANGE_TABS = ['available', 'downloaded'];

    public function __construct(private AssignmentService $assignmentService)
    {
    }

    /**
     * @return array<int, Action>
     */
    public function make(MyOffers $page): array
    {
        return [
            $this->viewDetails($page),
            app(TeamNotesActionFactory::class)->make(),
            app(UsageReferenceActionFactory::class)->make(),
            $this->downloadAgain($page),
            $this->download($page),
            $this->toggleWatchlist($page),
            $this->returnOffer($page),
        ];
    }

    /* -----------------------------------------------------------------
     | Public action factories
     | -----------------------------------------------------------------
     */

    public function viewDetails(MyOffers $page): Action
    {
        return EditAction::make('view_details')
            ->label(__('my_offers.table.actions.view_details'))
            ->icon('heroicon-m-eye')
            ->modalHeading(__('my_offers.modal.title'))
            ->modalWidth(Width::FourExtraLarge)
            ->schema(
                fn (?Assignment $record): ?Schema => $record !== null ? $page->getDetailsInfolist($record) : null
            )
            ->modalFooterActions([
                $this->submit($page),
                app(UsageReferenceActionFactory::class)->make(),
                $this->returnOffer($page),
            ])
            ->modalSubmitActionLabel(__('common.save'))
            ->modalCancelActionLabel(__('common.close'));
    }

    public function downloadAgain(MyOffers $page): ExportAction
    {
        return $this->exportRecord(ExportAction::make('download_again'))
            ->label(__('my_offers.table.actions.download_again'))
            ->icon('heroicon-m-arrow-path')
            ->color('gray')
            ->visible(
                fn (?Assignment $record): bool => $page->activeTab === 'downloaded'
                    && $this->videoStillStoresItsFiles($record)
            );
    }

    /**
     * Whether the video of an offer can still be delivered: a deleted video keeps its files until
     * the purge run removes them.
     * @param Assignment|null $record
     * @return bool
     */
    private function videoStillStoresItsFiles(?Assignment $record): bool
    {
        $video = $record?->videoWithTrashed;

        return $video !== null && $video->processing_status !== ProcessingStatusEnum::Deleted;
    }

    public function download(MyOffers $page): ExportAction
    {
        return $this->exportRecord(ExportAction::make('download'))
            ->label(__('my_offers.table.actions.download'))
            ->icon('heroicon-m-arrow-down-tray')
            ->color('primary')
            ->visible(
                fn (?Assignment $record): bool => $page->activeTab === 'available'
                    && !($record?->videoWithTrashed?->trashed() ?? false)
            );
    }

    private function exportRecord(ExportAction $action): ExportAction
    {
        return app(OfferExportActionConfigurator::class)->configure($action)
            ->modifyQueryUsing(fn (Builder $query, Assignment $record): Builder => $query->whereKey($record->getKey()));
    }

    /**
     * Marks an available offer for the channel's watchlist, or removes the mark.
     *
     * @param MyOffers $page The page whose active tab decides the visibility.
     *
     * @return Action
     */
    public function toggleWatchlist(MyOffers $page): Action
    {
        return Action::make('toggle_watchlist')
            ->label(fn (Assignment $record): string => $record->watchlistEntry !== null
                ? __('my_offers.table.actions.watchlist_remove')
                : __('my_offers.table.actions.watchlist_add'))
            ->icon(fn (Assignment $record): string => $record->watchlistEntry !== null
                ? 'heroicon-s-star'
                : 'heroicon-o-star')
            ->color(fn (Assignment $record): string => $record->watchlistEntry !== null ? 'warning' : 'gray')
            ->visible(fn (?Assignment $record): bool => $record !== null && $page->activeTab === 'available')
            ->action(function (Assignment $record): void {
                app(ToggleOfferWatchlist::class)->handle($record, auth()->user());
            });
    }

    public function returnOffer(MyOffers $page): Action
    {
        return Action::make('return')
            ->requiresConfirmation()
            ->label(__('my_offers.table.actions.return_offer'))
            ->color('danger')
            ->visible(fn (?Assignment $record): bool => $this->canChangeOffer($page, $record))
            ->schema([
                Select::make('reason')
                    ->label(__('offer_returns.field.label'))
                    ->helperText(__('offer_returns.field.help'))
                    ->placeholder(__('offer_returns.field.none'))
                    ->options(OfferReturnReasonEnum::options()),
            ])
            ->action(function (Assignment $record, array $data) use ($page) {
                $this->assignmentService->returnAssignment(
                    $record,
                    auth()->user(),
                    OfferReturnReasonEnum::tryFrom((string) ($data['reason'] ?? '')),
                );
                $page->resetTable();
            });
    }

    public function submit(MyOffers $page): Action
    {
        return Action::make('submit')
            ->label(__('common.save'))
            ->color('primary')
            ->visible(fn (?Assignment $record): bool => $this->canChangeOffer($page, $record))
            ->action(function (Assignment $record) use ($page): void {
                app(UpdateAssignmentNote::class)->handle($record, $page->note, auth()->user());
                Notification::make()
                    ->title(__('my_offers.notifications.note_updated.title'))
                    ->success()
                    ->send();
            });
    }

    /**
     * Whether an offer may still be returned or its note changed on the current tab.
     *
     * @param MyOffers $page The page whose active tab decides.
     * @param Assignment|null $record The offer of the table row or modal, if any.
     *
     * @return bool True for a returnable offer of a video that still exists, on the available or downloaded tab.
     */
    private function canChangeOffer(MyOffers $page, ?Assignment $record): bool
    {
        if ($record === null || $record->videoWithTrashed?->trashed()) {
            return false;
        }

        if (!in_array($page->activeTab, self::OFFER_CHANGE_TABS, true)) {
            return false;
        }

        return $this->assignmentService->canReturnAssignment($record);
    }
}
