<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\MyOffers\Table;

use App\Filament\Standard\Pages\MyOffers;
use App\Enum\ProcessingStatusEnum;
use App\Models\Assignment;
use App\Models\Video;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Illuminate\Database\Eloquent\Builder;

final class Columns
{
    /**
     * @return array<int, TextColumn>
     */
    public function make(MyOffers $page): array
    {
        return [
            $this->videoPreview($page),
            $this->videoTitle(),
            $this->uploaders($page),
            $this->categories(),
            $this->expiresAt($page),
            $this->status($page),
            $this->createdAt($page),
            $this->downloadedAt($page),
            $this->returnedAt($page),
            $this->teamNotes(),
        ];
    }

    /* -----------------------------------------------------------------
     | Public component factories
     | -----------------------------------------------------------------
     */

    /** Number of internal team notes and their average rating, empty without notes. */
    public function teamNotes(): TextColumn
    {
        return TextColumn::make('team_notes_count')
            ->label(__('offer_team_notes.column'))
            ->formatStateUsing(static function (int $state, Assignment $record): string {
                $average = $record->getAttribute('team_notes_avg_rating');
                if ($state === 0) {
                    return '-';
                }

                return $average === null
                    ? (string) $state
                    : sprintf('%d · ★ %s', $state, number_format((float) $average, 1, ',', ''));
            })
            ->toggleable();
    }

    public function videoPreview(MyOffers $page): ViewColumn
    {
        return ViewColumn::make('video_preview')
            ->label(__('filament.video_resource.view.fields.preview'))
            ->view('filament.forms.components.video-preview')
            ->visible(
                fn (): bool => in_array($page->activeTab, ['available', 'downloaded'], true)
            );
    }

    public function videoTitle(): TextColumn
    {
        return TextColumn::make('videoWithTrashed.original_name')
            ->label(__('my_offers.table.columns.video_title'))
            ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                'videoWithTrashed',
                fn (Builder $video): Builder => $video->where('original_name', 'like', "%{$search}%")
            ))
            ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy(
                Video::withTrashed()->select('original_name')->whereColumn('videos.id', 'assignments.video_id'),
                $direction
            ))
            ->limit(40)
            ->description(
                fn (Assignment $record): ?string => $record->videoWithTrashed?->processing_status
                    === ProcessingStatusEnum::Deleted
                    ? __('my_offers.table.no_longer_available')
                    : null
            )
            ->tooltip(
                fn (Assignment $record): string => $record->videoWithTrashed?->original_name ?? ''
            );
    }

    public function uploaders(MyOffers $page): TextColumn
    {
        return TextColumn::make('videoWithTrashed.clipsWithTrashed.user.display_name')
            ->label(__('my_offers.table.columns.uploader'))
            ->formatStateUsing(
                fn (Assignment $record): string => $this->resolveUploaders($record, $page)
            )
            ->limit(30);
    }

    /** What the video shows, empty when the uploader chose no category. */
    public function categories(): TextColumn
    {
        return TextColumn::make('categories')
            ->label(__('event_categories.plural'))
            ->state(
                static fn (Assignment $record): array => $record->videoWithTrashed
                    ?->shownCategories()->pluck('name')->all() ?? []
            )
            ->badge()
            ->color('gray')
            ->placeholder('-')
            ->toggleable();
    }

    public function expiresAt(MyOffers $page): TextColumn
    {
        return TextColumn::make('expires_at')
            ->label(
                fn (): string => $page->activeTab === 'expired'
                    ? __('my_offers.table.columns.expired_at')
                    : __('my_offers.table.columns.valid_until')
            )
            ->dateTime('d.m.Y H:i')
            ->description(
                fn (Assignment $record): string => $this->expiresDescription($record, $page)
            )
            ->color(
                fn (Assignment $record): string => $this->expiresColor($record, $page)
            )
            ->sortable()
            ->visible(
                fn (): bool => in_array($page->activeTab, ['available', 'expired'], true)
            );
    }

    public function status(MyOffers $page): TextColumn
    {
        return TextColumn::make('status')
            ->label(__('my_offers.table.columns.status'))
            ->badge()
            ->formatStateUsing(
                fn (Assignment $record): string => $record->downloads->isNotEmpty()
                    ? __('my_offers.table.status_badges.downloaded')
                    : __('my_offers.table.status_badges.available')
            )
            ->color(
                fn (Assignment $record): string => $record->downloads->isNotEmpty()
                    ? 'success'
                    : 'warning'
            )
            ->visible(
                fn (): bool => $page->activeTab === 'available'
            );
    }

    public function createdAt(MyOffers $page): TextColumn
    {
        return TextColumn::make('created_at')
            ->label(__('my_offers.table.columns.offered_at'))
            ->dateTime('d.m.Y H:i')
            ->sortable()
            ->visible(
                fn (): bool => in_array($page->activeTab, ['downloaded', 'expired', 'returned'], true)
            );
    }

    public function downloadedAt(MyOffers $page): TextColumn
    {
        return TextColumn::make('latestDownload.downloaded_at')
            ->label(__('my_offers.table.columns.downloaded_at'))
            ->dateTime('d.m.Y H:i')
            ->placeholder('-')
            ->sortable(query: fn (Builder $query, string $direction): Builder => $query->reorder()->orderByLatestDownload($direction))
            ->visible(
                fn (): bool => $page->activeTab === 'downloaded'
            );
    }

    public function returnedAt(MyOffers $page): TextColumn
    {
        return TextColumn::make('updated_at')
            ->label(__('my_offers.table.columns.returned_at'))
            ->dateTime('d.m.Y H:i')
            ->sortable()
            ->visible(
                fn (): bool => $page->activeTab === 'returned'
            );
    }

    /* -----------------------------------------------------------------
     | Private helpers (intentionally not part of the public API)
     | -----------------------------------------------------------------
     */

    private function resolveUploaders(Assignment $record, MyOffers $page): string
    {
        return ($record->videoWithTrashed?->clipsWithTrashed ?? collect())
            ->pluck('user.display_name')
            ->unique()
            ->filter()
            ->implode(', ')
            ?: '-';
    }

    private function expiresDescription(Assignment $record, MyOffers $page): string
    {
        if ($page->activeTab !== 'available' || !$record->expires_at) {
            return '';
        }

        $diff = now()->diffInDays($record->expires_at);

        if ($diff < 0) {
            return trans('common.expired');
        }

        if ($diff < 1) {
            $hours = now()->diffInHours($record->expires_at);

            return __('my_offers.table.columns.remaining_hours', [
                'hours' => max(0, $hours),
            ]);
        }

        return __('my_offers.table.columns.remaining_days', [
            'days' => (int)$diff,
        ]);
    }

    private function expiresColor(Assignment $record, MyOffers $page): string
    {
        if ($page->activeTab !== 'available' || !$record->expires_at) {
            return 'gray';
        }

        return now()->diffInDays($record->expires_at) < 3
            ? 'danger'
            : 'success';
    }
}
