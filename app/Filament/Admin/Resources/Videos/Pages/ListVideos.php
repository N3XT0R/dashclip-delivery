<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Videos\Pages;

use App\Application\Video\RetryVideoProcessingUseCase;
use App\Enum\Ingest\IngestRetryStateEnum;
use App\Enum\Ingest\IngestStepEnum;
use App\Enum\ProcessingStatusEnum;
use App\Filament\Admin\Resources\Videos\VideoResource;
use App\Models\Video;
use App\Services\Ingest\IngestRetryPolicy;
use App\Services\Ingest\IngestStateService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ListVideos extends ListRecords
{
    private const int RUNNING_HOURS = 2;
    private const int PENDING_HOURS = 6;
    private const int FIRST_OFFER_DAYS = 7;

    protected static string $resource = VideoResource::class;

    /**
     * Separate stalled processing from completed videos still awaiting a first offer.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('ingest.problems.all')),
            'failed' => Tab::make(__('ingest.problems.failed'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('processing_status', ProcessingStatusEnum::Failed)),
            'running' => $this->staleTab(ProcessingStatusEnum::Running, self::RUNNING_HOURS),
            'pending' => $this->staleTab(ProcessingStatusEnum::Pending, self::PENDING_HOURS),
            'waiting' => Tab::make(__('ingest.problems.waiting', ['days' => self::FIRST_OFFER_DAYS]))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('processing_status', ProcessingStatusEnum::Completed)
                    ->where('updated_at', '<=', now()->subDays(self::FIRST_OFFER_DAYS))
                    ->doesntHave('assignments')),
        ];
    }

    /**
     * Show processing details alongside the filename and allow filtering by time since the last update.
     */
    public function table(Table $table): Table
    {
        $table->getColumn('original_name')
            ->wrap(fn (): bool => $this->activeTab !== 'all')
            ->description(
                fn (Video $record, IngestStateService $ingest): ?string => $this->processingDetails($record, $ingest)
            );

        return $table
            ->pushColumns([
                TextColumn::make('updated_at')
                    ->label(__('ingest.problems.updated'))
                    ->dateTime('d.m.Y H:i')
                    ->description($this->lastStepTime(...))
                    ->sortable()
                    ->visible(fn (): bool => $this->activeTab !== 'all'),
            ])
            ->pushRecordActions([$this->retryAction()])
            ->pushFilters([
                SelectFilter::make('inactive_hours')
                    ->label(__('ingest.problems.age'))
                    ->options(__('ingest.problems.ages'))
                    ->query(static function (Builder $query, array $data): void {
                        $hours = (int)($data['value'] ?? 0);
                        if (in_array($hours, [24, 168, 720], true)) {
                            $query->where('updated_at', '<=', now()->subHours($hours));
                        }
                    }),
            ]);
    }

    /**
     * Starts a stuck or failed video again once its cause is fixed, with fresh attempts for its step.
     */
    private function retryAction(): Action
    {
        return Action::make('retry_processing')
            ->label(__('ingest.problems.retry.label'))
            ->icon('heroicon-o-arrow-path')
            ->requiresConfirmation()
            ->modalDescription(__('ingest.problems.retry.description'))
            ->visible(fn (Video $record): bool => in_array($this->activeTab, ['failed', 'running'], true)
                && VideoResource::canEdit($record))
            ->action(function (Video $record): void {
                app(RetryVideoProcessingUseCase::class)->handle($record);
                Notification::make()->title(__('ingest.problems.retry.done'))->success()->send();
            });
    }

    private function staleTab(ProcessingStatusEnum $status, int $hours): Tab
    {
        return Tab::make(__('ingest.problems.' . $status->value, ['hours' => $hours]))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->where('processing_status', $status)
                ->where('updated_at', '<=', now()->subHours($hours)));
    }

    private function lastStepTime(Video $record, IngestStateService $ingest): ?string
    {
        $latest = collect($ingest->getStoredSteps($record))
            ->pluck('finished_at')
            ->filter(static fn (mixed $time): bool => is_string($time) && Carbon::hasFormat($time, 'Y-m-d H:i:s'))
            ->max();

        return $latest === null ? null : __('ingest.problems.last_step', [
            'time' => Carbon::parse($latest)->format('d.m.Y H:i'),
        ]);
    }

    private function processingDetails(Video $video, IngestStateService $ingest): ?string
    {
        if (!in_array($this->activeTab, ['failed', 'running', 'pending'], true)) {
            return null;
        }

        $step = IngestStepEnum::tryFrom($ingest->getCurrentStep($video) ?? '');
        if ($step === null) {
            return __('ingest.problems.unknown');
        }

        $attempts = $ingest->getStepAttempts($video, $step);
        $details = [
            __('ingest.steps.' . $step->value),
            __('ingest.problems.attempts', ['count' => $attempts, 'max' => IngestRetryPolicy::MAX_ATTEMPTS]),
        ];
        $retryState = app(IngestRetryPolicy::class)->stateOf($video);
        if ($retryState !== IngestRetryStateEnum::RETRYABLE) {
            $details[] = __('ingest.problems.retry_states.' . $retryState->value);
        }
        if ($video->processing_status === ProcessingStatusEnum::Failed) {
            if ($attempts > 1) {
                $details[] = __('ingest.problems.repeated');
            }
            $details[] = __('ingest.problems.hints.' . $step->value);
        }

        return implode(' · ', $details);
    }
}
