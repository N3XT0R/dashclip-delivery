<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages\MyOffers\Table;

use App\Builders\AssignmentBuilder;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\User;
use App\Repository\EventCategoryRepository;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filters of the offer table. Every filter narrows the offers of the current channel only, and the
 * uploader choices come from that channel's offers.
 */
final class Filters
{
    public function __construct(private readonly EventCategoryRepository $eventCategories)
    {
    }

    /**
     * @return array<int, Filter|SelectFilter>
     */
    public function make(?Channel $channel): array
    {
        return [
            $this->watchlist(),
            $this->categories(),
            $this->duration(),
            $this->size(),
            $this->uploader($channel),
            $this->offeredAt(),
            $this->note(),
        ];
    }

    /** Only offers on the channel's watchlist that can still be taken. */
    public function watchlist(): Filter
    {
        return Filter::make('watchlist')
            ->label(__('my_offers.table.filters.watchlist'))
            ->toggle()
            ->query(static fn (AssignmentBuilder $query): Builder => $query->onWatchlist());
    }

    /** Offers with at least one of the chosen categories. */
    public function categories(): SelectFilter
    {
        return SelectFilter::make('categories')
            ->label(__('event_categories.plural'))
            ->multiple()
            ->options(fn (): array => $this->eventCategories->options())
            ->query(static fn (AssignmentBuilder $query, array $data): Builder => $query->when(
                $data['values'] ?? [],
                static fn (AssignmentBuilder $query, array $ids): Builder => $query->hasCategories($ids)
            ));
    }

    /** Clip duration in seconds, as cut by the uploader. */
    public function duration(): Filter
    {
        return $this->range(
            name: 'duration',
            unit: __('my_offers.table.filters.units.seconds'),
            apply: static fn (Builder $query, string $operator, int $value): Builder => $query->whereHas(
                'videoWithTrashed.clipsWithTrashed',
                static fn (Builder $clips): Builder => $operator === '>='
                    ? $clips->whereRaw('(end_sec - start_sec) >= ?', [$value])
                    : $clips->whereRaw('(end_sec - start_sec) <= ?', [$value])
            ),
        );
    }

    /** File size of the original video in megabytes. */
    public function size(): Filter
    {
        return $this->range(
            name: 'size',
            unit: __('my_offers.table.filters.units.megabytes'),
            apply: static fn (Builder $query, string $operator, int $value): Builder => $query->whereHas(
                'videoWithTrashed',
                static fn (Builder $video): Builder => $video->where('bytes', $operator, $value * 1024 * 1024)
            ),
        );
    }

    public function uploader(?Channel $channel): SelectFilter
    {
        return SelectFilter::make('uploader')
            ->label(__('my_offers.table.filters.uploader'))
            ->searchable()
            ->options(fn (): array => $this->uploaderOptions($channel))
            ->query(static fn (Builder $query, array $data): Builder => $query->when(
                $data['value'] ?? null,
                static fn (Builder $query, int|string $userId): Builder => $query->whereHas(
                    'videoWithTrashed.clipsWithTrashed',
                    static fn (Builder $clips): Builder => $clips->where('user_id', $userId)
                )
            ));
    }

    /** Date the offer was made, from and until, both inclusive. */
    public function offeredAt(): Filter
    {
        return Filter::make('offered_at')
            ->schema([
                DatePicker::make('from')->label(__('my_offers.table.filters.offered_from')),
                DatePicker::make('until')->label(__('my_offers.table.filters.offered_until')),
            ])
            ->query(static fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, static fn (Builder $q, string $date) => $q->whereDate(
                    'assignments.created_at',
                    '>=',
                    $date
                ))
                ->when($data['until'] ?? null, static fn (Builder $q, string $date) => $q->whereDate(
                    'assignments.created_at',
                    '<=',
                    $date
                )))
            ->indicateUsing(static fn (array $data): array => array_filter([
                'from' => ($data['from'] ?? null)
                    ? __('my_offers.table.filters.offered_from') . ': ' . $data['from'] : null,
                'until' => ($data['until'] ?? null)
                    ? __('my_offers.table.filters.offered_until') . ': ' . $data['until'] : null,
            ]));
    }

    /** Search in the channel's own notes on its offers. */
    public function note(): Filter
    {
        return Filter::make('note')
            ->schema([TextInput::make('text')->label(__('my_offers.table.filters.note'))])
            ->query(static fn (Builder $query, array $data): Builder => $query->when(
                trim((string) ($data['text'] ?? '')),
                static fn (Builder $q, string $text): Builder => $q->where('assignments.note', 'like', "%{$text}%")
            ))
            ->indicateUsing(static fn (array $data): array => trim((string) ($data['text'] ?? '')) !== ''
                ? ['text' => __('my_offers.table.filters.note') . ': ' . trim((string) $data['text'])]
                : []);
    }

    /**
     * A minimum and maximum filter whose indicators name the unit.
     *
     * @param Closure(Builder, string, int): Builder $apply Narrows the query by one bound ('>=' or '<=').
     */
    private function range(string $name, string $unit, Closure $apply): Filter
    {
        $min = __("my_offers.table.filters.{$name}_min");
        $max = __("my_offers.table.filters.{$name}_max");

        return Filter::make($name)
            ->schema([
                TextInput::make('min')->label("{$min} ({$unit})")->numeric()->minValue(0),
                TextInput::make('max')->label("{$max} ({$unit})")->numeric()->minValue(0),
            ])
            ->columns(2)
            ->query(static fn (Builder $query, array $data): Builder => $query
                ->when(
                    is_numeric($data['min'] ?? null),
                    static fn (Builder $q): Builder => $apply($q, '>=', (int) $data['min'])
                )
                ->when(
                    is_numeric($data['max'] ?? null),
                    static fn (Builder $q): Builder => $apply($q, '<=', (int) $data['max'])
                ))
            ->indicateUsing(static fn (array $data): array => array_filter([
                'min' => is_numeric($data['min'] ?? null) ? "{$min}: {$data['min']} {$unit}" : null,
                'max' => is_numeric($data['max'] ?? null) ? "{$max}: {$data['max']} {$unit}" : null,
            ]));
    }

    /**
     * Uploaders of clips offered to this channel, so no other channel's submitters are suggested.
     *
     * @return array<int, string> display names by user id
     */
    private function uploaderOptions(?Channel $channel): array
    {
        if ($channel === null) {
            return [];
        }

        $offeredVideoIds = Assignment::query()->where('channel_id', $channel->getKey())->select('video_id');
        $uploaderIds = Clip::withTrashed()->whereIn('video_id', $offeredVideoIds)->select('user_id');

        return User::query()
            ->whereIn('id', $uploaderIds)
            ->get()
            ->mapWithKeys(static fn (User $user): array => [$user->getKey() => (string) $user->display_name])
            ->sort()
            ->all();
    }
}
