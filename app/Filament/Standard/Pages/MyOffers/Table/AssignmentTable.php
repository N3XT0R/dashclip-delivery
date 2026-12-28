<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\MyOffers\Table;

use App\Filament\Standard\Pages\MyOffers;
use App\Models\Assignment;
use App\Models\Channel;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final readonly class AssignmentTable
{
    public function __construct(
        private Columns $columns,
        private Actions $actions,
        private BulkActions $bulkActions,
        private Filters $filters,
    ) {
    }

    public function make(
        Table $table,
        MyOffers $page,
        ?Channel $channel,
    ): Table {
        return $table
            ->query($this->baseQuery($channel))
            ->modelLabel(__('my_offers.offer'))
            ->pluralModelLabel(__('my_offers.offers'))
            ->columns($this->columns->make($page))
            ->filters($this->filters->make($channel))
            ->recordActions($this->actions->make($page))
            ->toolbarActions($this->bulkActions->make($page))
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading(__('my_offers.table.empty_state.heading'))
            ->emptyStateDescription(
                $this->emptyStateDescription($page)
            );
    }

    public function baseQuery(?Channel $channel): Builder
    {
        if (!$channel) {
            return Assignment::query()->where('channel_id', -1);
        }

        return Assignment::query()
            ->where('channel_id', $channel->getKey())
            ->with(['video', 'videoWithTrashed.clipsWithTrashed.user', 'videoWithTrashed.clipsWithTrashed.categories', 'downloads', 'latestDownload', 'watchlistEntry'])
            ->withCount('teamNotes')
            ->withAvg('teamNotes', 'rating');
    }

    private function emptyStateDescription(MyOffers $page): string
    {
        return match ($page->activeTab) {
            'downloaded' => __('my_offers.messages.no_videos_downloaded'),
            'expired' => __('my_offers.messages.no_expired_offers'),
            'returned' => __('my_offers.messages.no_returned_offers'),
            default => __('my_offers.table.empty_state.description'),
        };
    }
}
