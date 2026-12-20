<?php

namespace App\Filament\Standard\Resources;

use App\Application\Video\SwitchDeliveredVersionUseCase;
use App\Enum\ProcessingStatusEnum;
use App\Enum\Video\DeliveredVersionEnum;
use App\Exceptions\Video\VersionNotSwitchableException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use App\Jobs\BlurVideoNowJob;
use App\Services\Censor\VideoCensorInterface;
use App\Application\Ingest\GetVideoIngestStatusUseCase;
use App\Application\Video\DeleteVideoUseCase;
use App\Application\Video\IsDeletableUseCase;
use App\Enum\StatusEnum;
use App\Exceptions\Video\VideoNotDeletableException;
use App\Filament\Standard\Resources\VideoResource\Pages;
use App\Filament\Standard\Resources\VideoResource\RelationManagers\AssignmentsRelationManager;
use App\Models\Video;
use App\Repository\VideoRepository;
use Auth;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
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

                                TextEntry::make('blurred')
                                    ->label(__('filament.video_resource.view.fields.blurred'))
                                    ->translateLabel()
                                    ->state(__('filament.video_resource.view.fields.blurred_state'))
                                    ->icon(Heroicon::OutlinedShieldCheck)
                                    ->visible(fn (Video $record): bool => $record->hasBlurredPlates()),

                                TextEntry::make('created_at')
                                    ->label(__('filament.video_resource.view.fields.created_at'))
                                    ->translateLabel()
                                    ->dateTime('d.m.Y, H:i'),

                                TextEntry::make('status_label')
                                    ->label(__('filament.video_resource.view.fields.status'))
                                    ->translateLabel()
                                    ->badge()
                                    ->state(fn (Video $record) => self::determineStatusLabel($record))
                                    ->color(fn (Video $record) => self::statusColor(
                                        self::determineStatusLabel($record),
                                    ))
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
                        if ($record->processing_status === null) {
                            return __('status.processing_status.unknown');
                        }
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
                    ->getStateUsing(function (Video $record) {
                        return $record->clips()?->first()?->getAttribute('bundle_key');
                    })
                    ->limit(60),
                TextColumn::make('role')
                    ->label(__('filament.video_resource.view.fields.view_type'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'clips',
                        fn (Builder $clipQuery): Builder => $clipQuery->where('role', 'like', "%{$search}%")
                    ))
                    ->getStateUsing(fn (?Video $record) => $record->clips()?->first()?->getAttribute('role')),
                TextColumn::make('duration')
                    ->label(__('filament.video_resource.view.fields.duration'))
                    ->state(fn (
                        Video $record
                    ) => self::formatDuration($record->clips()?->first()?->getAttribute('duration')))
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
                    ->color(fn (Video $record) => self::statusColor(
                        self::determineStatusLabel($record),
                    ))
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
                self::blurNowAction(),
                self::switchVersionAction(),
                ViewAction::make('view-details')
                    ->defaultColor('gray')
                    ->label(__('filament.video_resource.view.fields.view_details'))
                    ->icon('heroicon-m-eye')
                    ->button(),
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
            ->with('clipsWithTrashed.preferredChannel')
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
    /**
     * Lets the submitter have the plates blurred after the upload, for videos that carry only
     * their original.
     */
    private static function blurNowAction(): Action
    {
        return Action::make('blur-now')
            ->defaultColor('gray')
            ->iconButton()
            ->icon(Heroicon::OutlinedShieldCheck)
            ->label(__('video_versions.blur_now.action'))
            ->tooltip(__('video_versions.blur_now.action'))
            ->requiresConfirmation()
            ->modalDescription(__('video_versions.blur_now.confirm'))
            ->visible(fn (Video $record): bool => self::mayBlurNow($record))
            ->action(function (Video $record): void {
                BlurVideoNowJob::dispatch((int)$record->getKey(), (int)Filament::auth()->id());

                Notification::make()
                    ->title(__('video_versions.blur_now.queued'))
                    ->success()
                    ->send();
            });
    }

    /**
     * Only the submitter asks for this, only while the video is ready, carries one version and
     * this installation can blur at all.
     */
    private static function mayBlurNow(Video $record): bool
    {
        if ($record->trashed() || $record->hasBothVersions()) {
            return false;
        }

        if ($record->processing_status !== ProcessingStatusEnum::Completed) {
            return false;
        }

        return app(VideoCensorInterface::class)->isAvailable() && self::isSubmitter($record);
    }

    /**
     * Lets the submitter decide which of the two versions of a video is handed out from now on.
     */
    private static function switchVersionAction(): Action
    {
        return Action::make('switch-version')
            ->defaultColor('gray')
            ->iconButton()
            // filled shield while the blurred version is the one going out, outlined while it is not
            ->icon(fn (Video $record): Heroicon => $record->hasBlurredPlates()
                ? Heroicon::ShieldCheck
                : Heroicon::OutlinedShieldCheck)
            ->label(fn (Video $record): string => self::switchVersionLabel($record))
            ->tooltip(fn (Video $record): string => self::switchVersionLabel($record))
            ->requiresConfirmation()
            ->modalDescription(fn (Video $record): string => __(
                'video_versions.' . ($record->delivered_version?->other()?->value
                    ?? DeliveredVersionEnum::ORIGINAL->value) . '.confirm'
            ))
            ->visible(fn (Video $record): bool => self::mayChooseVersion($record))
            ->action(function (Video $record): void {
                try {
                    $switched = app(SwitchDeliveredVersionUseCase::class)
                        ->handle($record, Filament::auth()->user());
                } catch (VersionNotSwitchableException) {
                    Notification::make()
                        ->title(__('filament.video_resource.view.messages.version_not_switchable'))
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title(__('filament.video_resource.view.messages.version_switched', [
                        'version' => $switched->label(),
                    ]))
                    ->success()
                    ->send();
            });
    }

    /**
     * What the switch would hand out, used as the label and as the hint on the icon.
     */
    private static function switchVersionLabel(Video $record): string
    {
        return $record->delivered_version?->other()?->action()
            ?? __('video_versions.original.action');
    }

    /**
     * Only the person who submitted the video decides this, and only while both files are there.
     */
    private static function mayChooseVersion(Video $record): bool
    {
        if ($record->trashed() || !$record->hasBothVersions()) {
            return false;
        }

        if ($record->processing_status === ProcessingStatusEnum::Deleted) {
            return false;
        }

        return self::isSubmitter($record);
    }

    /**
     * Whether the person looking at the list submitted this video themselves.
     */
    private static function isSubmitter(Video $record): bool
    {
        return $record->clipsWithTrashed
            ->contains(fn ($clip): bool => (int)$clip->user_id === (int)Filament::auth()->id());
    }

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
