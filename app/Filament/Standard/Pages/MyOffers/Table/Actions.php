<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\MyOffers\Table;

use App\Application\Assignment\UpdateAssignmentNote;
use App\Enum\ProcessingStatusEnum;
use App\Filament\Standard\Pages\MyOffers;
use App\Models\Assignment;
use App\Services\AssignmentService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;

final readonly class Actions
{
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
            app(UsageReferenceActionConfigurator::class)->make(),
            $this->downloadAgain($page),
            $this->download($page),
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
                app(UsageReferenceActionConfigurator::class)->make(),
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

    public function returnOffer(MyOffers $page): Action
    {
        return Action::make('return')
            ->requiresConfirmation()
            ->label(__('my_offers.table.actions.return_offer'))
            ->color('danger')
            ->visible(function (?Assignment $record) use ($page): bool {
                $tabs = ['available', 'downloaded'];
                if ($record === null) {
                    return false;
                }

                if ($record->videoWithTrashed?->trashed()) {
                    return false;
                }

                if (!in_array($page->activeTab, $tabs, true)) {
                    return false;
                }

                return $this->assignmentService->canReturnAssignment($record);
            })
            ->action(function (Assignment $record) use ($page) {
                $this->assignmentService->returnAssignment($record, auth()->user());
                $page->resetTable();
            });
    }

    public function submit(MyOffers $page): Action
    {
        return Action::make('submit')
            ->label(__('common.save'))
            ->color('primary')
            ->visible(function (?Assignment $record) use ($page): bool {
                $tabs = ['available', 'downloaded'];
                if ($record === null) {
                    return false;
                }

                if ($record->videoWithTrashed?->trashed()) {
                    return false;
                }

                if (!in_array($page->activeTab, $tabs, true)) {
                    return false;
                }

                return $this->assignmentService->canReturnAssignment($record);
            })
            ->action(function (Assignment $record) use ($page): void {
                app(UpdateAssignmentNote::class)->handle($record, $page->note, auth()->user());
                Notification::make()
                    ->title(__('my_offers.notifications.note_updated.title'))
                    ->success()
                    ->send();
            });
    }
}
