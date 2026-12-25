<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Enum\Video\VideoSimilarityStatusEnum;
use App\Filament\Admin\Resources\Videos\VideoResource;
use App\Models\Video;
use App\Models\VideoSimilarityMatch;
use App\Repository\VideoSimilarityRepository;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Possible duplicates found during ingest. Administrators decide; nothing is deleted or rejected
 * because of a match.
 */
class SimilarVideos extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    public static function canAccess(): bool
    {
        return VideoResource::canViewAny();
    }

    public static function getNavigationLabel(): string
    {
        return __('video_similarity.title');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('filament.admin.navigation.media');
    }

    public function getTitle(): string
    {
        return self::getNavigationLabel();
    }

    public function getSubheading(): string
    {
        return __('video_similarity.subheading');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => VideoSimilarityMatch::query()->with(['video.team', 'similarVideo.team', 'reviewer']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                $this->videoColumn('video', __('video_similarity.columns.new_video')),
                $this->videoColumn('similarVideo', __('video_similarity.columns.earlier_video')),
                TextColumn::make('score')
                    ->label(__('video_similarity.columns.score'))
                    ->formatStateUsing(static fn (float $state): string => number_format($state * 100, 0).' %')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('video_similarity.columns.status'))
                    ->badge()
                    ->formatStateUsing(static fn (VideoSimilarityStatusEnum $state): string => $state->label())
                    ->color(static fn (VideoSimilarityStatusEnum $state): string => $state->color())
                    ->description(static fn (VideoSimilarityMatch $record): ?string => $record->reviewer?->name),
                TextColumn::make('created_at')
                    ->label(__('video_similarity.columns.found_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('video_similarity.columns.status'))
                    ->options(collect(VideoSimilarityStatusEnum::cases())->mapWithKeys(
                        static fn (VideoSimilarityStatusEnum $status): array => [$status->value => $status->label()]
                    )->all())
                    ->default(VideoSimilarityStatusEnum::OPEN->value),
            ])
            ->recordActions([
                $this->reviewAction('confirm', VideoSimilarityStatusEnum::CONFIRMED, 'danger'),
                $this->reviewAction('dismiss', VideoSimilarityStatusEnum::DISMISSED, 'gray'),
            ]);
    }

    private function videoColumn(string $relation, string $label): TextColumn
    {
        return TextColumn::make($relation.'.original_name')
            ->label($label)
            ->description(static fn (VideoSimilarityMatch $record): ?string => $record->{$relation}?->team?->name)
            ->url(static fn (VideoSimilarityMatch $record): ?string => self::videoUrl($record->{$relation}))
            ->limit(50);
    }

    private static function videoUrl(?Video $video): ?string
    {
        return $video !== null && !$video->trashed() ? VideoResource::getUrl('view', ['record' => $video]) : null;
    }

    private function reviewAction(string $name, VideoSimilarityStatusEnum $status, string $color): Action
    {
        return Action::make($name)
            ->label(__('video_similarity.actions.'.$name))
            ->color($color)
            ->visible(static fn (VideoSimilarityMatch $record): bool => $record->status === VideoSimilarityStatusEnum::OPEN)
            ->action(static fn (VideoSimilarityMatch $record) => app(VideoSimilarityRepository::class)->review($record, $status, auth()->user()));
    }
}
