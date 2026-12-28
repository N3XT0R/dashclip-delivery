<?php

declare(strict_types=1);

namespace App\Filament\Standard\Resources\VideoResource\Pages;

use App\Filament\Standard\Resources\VideoResource;
use App\Models\Video;
use App\Services\VideoTimelineService;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

/**
 * @extends ViewRecord<Video>
 */
class ViewVideo extends ViewRecord
{
    protected static string $resource = VideoResource::class;

    /**
     * Append the authorized video's recorded history below its current status.
     */
    #[Unexposed]
    public function infolist(Schema $schema): Schema
    {
        $details = parent::infolist($schema)->getComponents(withHidden: true);
        $history = app(VideoTimelineService::class)->history($this->getRecord());

        return $schema->components([
            ...$details,
            Section::make(__('video_timeline.heading'))
                ->icon(Heroicon::OutlinedClock)
                ->description($history[0]['time']
                    ? __('video_timeline.latest', ['event' => $history[0]['event']])
                    : null)
                ->collapsible()
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('video_history')
                        ->hiddenLabel()
                        ->state($history)
                        ->contained(false)
                        ->columns(['md' => 6])
                        ->schema([
                            TextEntry::make('time')
                                ->hiddenLabel()
                                ->dateTime('d.m.Y, H:i:s')
                                ->placeholder(__('video_timeline.unknown'))
                                ->color('gray')
                                ->columnSpan(['md' => 2]),
                            TextEntry::make('event')
                                ->hiddenLabel()
                                ->weight(FontWeight::Medium)
                                ->columnSpan(['md' => 2]),
                            TextEntry::make('channel')
                                ->hiddenLabel()
                                ->icon(Heroicon::OutlinedTv),
                            TextEntry::make('round')
                                ->hiddenLabel()
                                ->badge()
                                ->formatStateUsing(fn (int $state): string => __('video_timeline.round', [
                                    'number' => $state,
                                ])),
                            ViewEntry::make('usage')
                                ->hiddenLabel()
                                ->view('filament.standard.components.timeline-usage')
                                ->visible(static fn (?array $state): bool => $state !== null)
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }
}
