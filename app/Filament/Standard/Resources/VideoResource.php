<?php

namespace App\Filament\Standard\Resources;

use App\Application\Ingest\GetVideoIngestStatusUseCase;
use App\Application\Video\DeleteVideoUseCase;
use App\Application\Video\IsDeletableUseCase;
use App\Application\Video\ResubmitVideoUseCase;
use App\DTO\Video\VideoResubmissionCheckDto;
use App\Enum\StatusEnum;
use App\Exceptions\Video\VideoNotDeletableException;
use App\Exceptions\Video\VideoNotResubmittableException;
use App\Filament\Standard\Resources\VideoResource\Pages;
use App\Filament\Standard\Resources\VideoResource\RelationManagers\AssignmentsRelationManager;
use App\Models\Video;
use App\Repository\VideoRepository;
use App\Services\Video\VideoResubmissionService;
use Auth;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VideoResource extends Resource
{
    protected static ?string $model = Video::class;

    protected static ?string $modelLabel = 'filament.video_resource.model_label';
    protected static ?string $pluralModelLabel = 'filament.video_resource.plural_model_label';
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;
    protected static ?string $recordTitleAttribute = 'original_name';

    public static function getModelLabel(): string
    {
        return __('filament.video_resource.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.video_resource.plural_model_label');
    }


    public static function getNavigationGroup(): string
    {
        return __('nav.media');
    }

    public static function getNavigationBadge(): ?string
    {
        return app(VideoRepository::class)->getVideoCountForUser(Auth::user());
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Grid::make()
                    ->columns([
                        'md' => 2,
                    ])
                    ->schema([
                        ViewField::make('video_preview')
                            ->label(__('filament.video_resource.view.fields.video_preview'))
                            ->translateLabel()
                            ->view('filament.forms.components.video-preview')
                            ->columnSpan(1)
                            ->extraAttributes(['class' => 'rounded-lg shadow-md w-full max-w-xs']),

                        Grid::make()
                            ->schema([
                                TextEntry::make('original_name')
                                    ->label(__('filament.video_resource.view.fields.original_name'))
                                    ->translateLabel(),

                                TextEntry::make('duration')
                                    ->label(__('filament.video_resource.view.fields.duration'))
                                    ->translateLabel()
                                    ->state(function (Video $record) {
                                        return self::formatDuration(
                                            $record->clips()?->first()?->getAttribute('duration')
                                        );
                                    }),

                                TextEntry::make('bundle_key')
                                    ->label(__('filament.video_resource.view.fields.bundle_key'))
                                    ->translateLabel()
                                    ->state(function (Video $record) {
                                        return $record->clips()?->first()?->getAttribute('bundle_key');
                                    })
                                    ->extraAttributes(['class' => 'text-lg font-semibold']),

                                TextEntry::make('preferred_channel')
                                    ->label(__('filament.video_resource.view.fields.preferred_channel'))
                                    ->translateLabel()
                                    ->state(fn (Video $record) => self::preferredChannelName($record))
                                    ->visible(fn (Video $record) => filled(self::preferredChannelName($record))),

                                TextEntry::make('categories')
                                    ->label(__('event_categories.plural'))
                                    ->badge()
                                    ->color('gray')
                                    ->state(fn (Video $record): array => $record->shownCategories()->pluck('name')->all())
                                    ->visible(fn (Video $record): bool => $record->shownCategories()->isNotEmpty()),

                                TextEntry::make('created_at')
                                    ->label(__('filament.video_resource.view.fields.created_at'))
                                    ->translateLabel()
                                    ->dateTime('d.m.Y, H:i'),

                                TextEntry::make('status_label')
                                    ->label(__('filament.video_resource.view.fields.status'))
                                    ->translateLabel()
                                    ->badge()
                                    ->state(fn (Video $record) => self::determineStatusLabel($record))
                                    ->color(fn (Video $record) => self::statusColor(self::determineStatusLabel($record)))
                                    ->icon(fn (Video $record) => self::statusIcon(self::determineStatusLabel($record))),

                                TextEntry::make('available_assignments_count')
                                    ->label(__('filament.video_resource.view.fields.available_assignments_count'))
                                    ->translateLabel(),

                                TextEntry::make('expired_assignments_count')
                                    ->label(__('filament.video_resource.view.fields.expired_assignments_count'))
                                    ->translateLabel(),
                            ])
                            ->columns(2),
                    ]),

                ViewEntry::make('ingest_status')
                    ->view('filament.standard.components.infolists.ingest.status')
                    ->label(__('filament.video_resource.view.fields.processing_status'))
                    ->translateLabel()
                    ->state(fn (Video $record) => [
                        'processingStatus' => $record->processing_status,
                        'ingestStatus' => app(GetVideoIngestStatusUseCase::class)->handle($record),
                    ])
                    ->columnSpanFull()
                    ->poll('5s'),
                Grid::make()
                    ->schema([
                        TextEntry::make('assignmentWithNote.note')
                            ->label(__('filament.video_resource.view.fields.note'))
                            ->visible(fn (Video $record) => !empty($record->assignmentWithNote?->note))
                            ->translateLabel(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Video $record) => $record->trashed()
                ? null
                : static::getUrl('view', ['record' => $record]))
            ->columns([
                ViewColumn::make('video_preview')
                    ->label(__('filament.video_resource.view.fields.preview'))
                    ->view('filament.forms.components.video-preview')
                    ->extraAttributes(['class' => 'rounded-lg shadow-md w-full max-w-xs']),
                TextColumn::make('original_name')
                    ->label(__('filament.video_resource.view.fields.original_name'))
                    ->description(__('filament.video_resource.view.fields.original_name_description'))
                    ->sortable()
                    ->searchable()
                    ->limit(60),
                TextColumn::make('processing_status')
                    ->label(__('filament.video_resource.view.fields.processing_status'))
                    ->translateLabel()
                    ->badge()
                    ->formatStateUsing(function (Video $record) {
                        return __('status.processing_status.' . $record->processing_status->value);
                    }),
                TextColumn::make('preferred_channel')
                    ->label(__('filament.video_resource.view.fields.preferred_channel'))
                    ->toggleable()
                    ->placeholder('–')
                    ->getStateUsing(fn (Video $record): ?string => self::preferredChannelName($record)),
                TextColumn::make('bundle')
                    ->label(__('filament.video_resource.view.fields.bundle_key'))
                    ->sortable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'clips',
                        fn (Builder $clipQuery): Builder => $clipQuery->where('bundle_key', 'like', "%{$search}%")
                    ))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->getStateUsing(fn (Video $record) => $record->clips->first()?->getAttribute('bundle_key'))
                    ->limit(60),
                TextColumn::make('role')
                    ->label(__('filament.video_resource.view.fields.view_type'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'clips',
                        fn (Builder $clipQuery): Builder => $clipQuery->where('role', 'like', "%{$search}%")
                    ))
                    ->getStateUsing(fn (?Video $record) => $record?->clips->first()?->getAttribute('role')),
                TextColumn::make('duration')
                    ->label(__('filament.video_resource.view.fields.duration'))
                    ->state(fn (Video $record) => self::formatDuration(
                        $record->clips->first()?->getAttribute('duration')
                    ))
                    ->tooltip(__('filament.video_resource.view.fields.duration_tooltip'))
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label((__('filament.video_resource.view.fields.created_at')))
                    ->dateTime('d.m.Y, H:i')
                    ->sortable(),

                TextColumn::make('status_label')
                    ->label(__('filament.video_resource.view.fields.status'))
                    ->badge()
                    ->state(fn (Video $record) => self::determineStatusLabel($record))
                    ->color(fn (Video $record) => self::statusColor(self::determineStatusLabel($record)))
                    ->icon(fn (Video $record) => self::statusIcon(self::determineStatusLabel($record)))
                    ->sortable(query: fn (
                        Builder $query,
                        string $direction
                    ) => $query->orderBy('available_assignments_count', $direction)),

                TextColumn::make('available_assignments_count')
                    ->label(__('filament.video_resource.view.fields.available_assignments_count'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),

                TextColumn::make('expired_assignments_count')
                    ->label(__('filament.video_resource.view.fields.expired_assignments_count'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('assignment_state')
                    ->label(__('filament.video_resource.view.fields.status'))
                    ->options(__('status.assignment_state'))
                    ->default('all')
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? 'all') {
                            'active' => $query->whereHas('assignments', function (Builder $assignmentQuery) {
                                $assignmentQuery
                                    ->whereIn('status', StatusEnum::getReadyStatus())
                                    ->where(function (Builder $expiryQuery) {
                                        $expiryQuery
                                            ->whereNull('expires_at')
                                            ->orWhere('expires_at', '>', now());
                                    });
                            }),
                            'downloaded' => $query->whereHas(
                                'assignments',
                                fn (Builder $assignmentQuery) => $assignmentQuery->where(
                                    'status',
                                    StatusEnum::PICKEDUP->value
                                )
                            ),
                            'expired' => $query->whereHas(
                                'assignments',
                                fn (Builder $assignmentQuery) => $assignmentQuery->where(
                                    'status',
                                    StatusEnum::EXPIRED->value
                                )
                            ),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                ViewAction::make('view-details')
                    ->defaultColor('gray')
                    ->label(__('filament.video_resource.view.fields.view_details'))
                    ->icon('heroicon-m-eye')
                    ->button(),
                self::resubmitAction(),
                DeleteAction::make('delete')
                    ->icon('heroicon-m-trash')
                    ->button()
                    ->requiresConfirmation()
                    ->hidden(fn (Video $record) => $record->trashed()
                        || false === app(IsDeletableUseCase::class)->handle($record))
                    ->using(static function (Video $record): bool {
                        try {
                            app(DeleteVideoUseCase::class)->handle($record);
                        } catch (VideoNotDeletableException) {
                            return false;
                        }

                        return true;
                    })
                    ->failureNotificationTitle(__('filament.video_resource.view.messages.not_deletable'))
                    ->color('danger'),
            ])
            ->toolbarActions([])
            ->emptyStateHeading(__('filament.video_resource.view.messages.no_videos'))
            ->emptyStateDescription(__('filament.video_resource.view.messages.table_description'));
    }

    /**
     * Offers a finished video again. The dialog states the rule that allows or prevents it before
     * anything is confirmed.
     */
    private static function resubmitAction(): Action
    {
        $check = static fn (Video $record): VideoResubmissionCheckDto => app(VideoResubmissionService::class)
            ->check($record, Filament::auth()->user());

        return Action::make('resubmit')
            ->label(__('video_resubmission.action'))
            ->icon('heroicon-m-arrow-path')
            ->button()
            ->color('gray')
            ->visible(static fn (Video $record): bool => $record->trashed())
            ->modalHeading(__('video_resubmission.heading'))
            ->modalDescription(static fn (Video $record): string => $check($record)->message()
                . ' ' . __('video_resubmission.rules'))
            ->modalSubmitActionLabel(__('video_resubmission.confirm'))
            ->modalSubmitAction(static fn (Action $action, Video $record): Action|false => $check($record)->state->isAllowed()
                ? $action
                : false)
            ->action(static function (Video $record): void {
                try {
                    app(ResubmitVideoUseCase::class)->handle($record, Filament::auth()->user());
                } catch (VideoNotResubmittableException $exception) {
                    Notification::make()->danger()->title(__('video_resubmission.failed'))
                        ->body($exception->check->message())->send();

                    return;
                }

                Notification::make()->success()->title(__('video_resubmission.done'))->send();
            });
    }

    public static function getRelations(): array
    {
        return [
            AssignmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVideos::route('/'),
            'create' => Pages\CreateVideo::route('/create'),
            'view' => Pages\ViewVideo::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            // videos whose distribution is finished are deleted; the submitter still sees them as such
            ->withTrashed()
            ->with(['clips', 'clipsWithTrashed.preferredChannel', 'clipsWithTrashed.categories'])
            ->whereHas('clipsWithTrashed', function (Builder $query) {
                $query->where('clips.user_id', Filament::auth()->id());
            })
            ->withCount([
                'assignments as available_assignments_count' => function (Builder $query) {
                    $query
                        ->whereIn('status', StatusEnum::getReadyStatus())
                        ->where(function (Builder $expiryQuery) {
                            $expiryQuery
                                ->whereNull('expires_at')
                                ->orWhere('expires_at', '>', now());
                        });
                },
                'assignments as expired_assignments_count' => fn (Builder $query) => $query->where(
                    fn (Builder $statusQuery) => $statusQuery
                        ->where('status', StatusEnum::EXPIRED->value)
                        ->orWhere(fn (Builder $readyQuery) => $readyQuery
                            ->whereIn('status', StatusEnum::getReadyStatus())
                            ->whereNotNull('expires_at')
                            ->where('expires_at', '<=', now()))
                ),
                'assignments as downloaded_assignments_count' => fn (Builder $query) => $query->where(
                    'status',
                    StatusEnum::PICKEDUP->value
                ),
                'assignments as assignments_count',
            ]);
    }

    /**
     * Name of the channel the submitter asked this video to be offered to.
     *
     * @param Video $record
     * @return string|null
     */
    private static function preferredChannelName(Video $record): ?string
    {
        return $record->clipsWithTrashed
            ->first()
            ?->preferredChannel
            ?->getAttribute('name');
    }

    private static function formatDuration(?int $duration): string
    {
        if (!$duration || $duration <= 0) {
            return '–';
        }

        $minutes = intdiv($duration, 60);
        $seconds = $duration % 60;

        return sprintf('%d:%02d', $minutes, $seconds);
    }

    private static function determineStatusLabel(Video $video): string
    {
        $available = (int)$video->getAttribute('available_assignments_count');
        $expired = (int)$video->getAttribute('expired_assignments_count');
        $total = (int)$video->getAttribute('assignments_count');
        $downloaded = (int)$video->getAttribute('downloaded_assignments_count');

        return match (true) {
            $video->trashed() => __('status.distribution_status.finished'),
            $downloaded > 0 => __('status.distribution_status.downloaded'),
            $available > 0 => __('status.distribution_status.available'),
            $expired > 0 => __('status.distribution_status.expired'),
            $total > 0 && $available === 0 => __('status.distribution_status.all_distributed'),
            default => __('status.distribution_status.preparing'),
        };
    }

    private static function statusColor(string $label): string
    {
        return match ($label) {
            __('status.distribution_status.finished') => 'gray',
            __('status.distribution_status.available') => 'success',
            __('status.distribution_status.all_distributed') => 'primary',
            __('status.distribution_status.expired') => 'gray',
            default => 'warning',
        };
    }

    private static function statusIcon(string $label): string
    {
        return match ($label) {
            __('status.distribution_status.available') => 'heroicon-m-sparkles',
            __('status.distribution_status.all_distributed') => 'heroicon-m-check-badge',
            __('status.distribution_status.expired') => 'heroicon-m-clock',
            default => 'heroicon-m-arrow-path',
        };
    }
}
