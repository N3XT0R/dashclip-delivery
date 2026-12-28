<?php

namespace App\Filament\Standard\Resources\VideoResource\Pages;

use App\Events\Video\VideoQueuedForIngest;
use App\Filament\Standard\Resources\VideoResource;
use App\Filament\Standard\Resources\VideoResource\Concerns\SuggestsScenes;
use App\Models\Clip;
use App\Models\Team;
use App\Models\Video;
use App\Repository\ClipRepository;
use App\Repository\EventCategoryRepository;
use App\Repository\TeamRepository;
use App\Services\Channel\UploadTargetChannelService;
use App\Services\Team\SubmitterNameService;
use Carbon\CarbonInterval;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CreateVideo extends CreateRecord
{
    use SuggestsScenes;

    protected static string $resource = VideoResource::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::ArrowUpTray;

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->title(__('filament.video_upload.form.messages.success.process_started'))
            ->success();
    }

    public static function getNavigationGroup(): string
    {
        return __('filament.video_upload.navigation_group');
    }

    public function getTitle(): string|Htmlable
    {
        return __('filament.video_upload.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('filament.video_upload.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.video_upload.navigation_label');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        $this->getFileComponent(),
                        $this->getDurationComponent(),
                        TextEntry::make('upload_hint')
                            ->label(__('filament.video_upload.form.fields.upload_hint'))
                            ->state(__('filament.video_upload.form.fields.upload_hint_state'))
                            ->visible(fn (Get $get): bool => (int)($get('duration') ?? 0) < 1)
                            ->extraAttributes(['class' => 'text-sm text-gray-500 italic'])
                            ->columnSpanFull(),
                        $this->timeFields(),
                        $this->getSceneSuggestionComponent(),
                        $this->getClipSelectorComponent(),
                        Textarea::make('clip.note')->label(__('filament.video_upload.form.fields.note'))
                            ->rows(5)
                            ->autosize()
                            ->trim(),
                        $this->getCategoriesComponent(),
                        TextInput::make('clip.bundle_key')
                            ->label(__('filament.video_upload.form.fields.bundle_key'))
                            ->datalist(
                                Clip::query()
                                    ->whereNotNull('bundle_key')
                                    ->whereHas('video', fn ($q) => $q->doesntHave('assignments'))
                                    ->pluck('bundle_key')
                                    ->unique()
                                    ->values()
                                    ->all()
                            )
                            ->trim()
                            ->helperText(
                                __('filament.video_upload.form.fields.bundle_key_helper_text')
                            ),
                        TextInput::make('clip.role')->label(__('filament.video_upload.form.fields.role'))
                            ->datalist([
                                'F' => 'Front',
                                'R' => 'Rear',
                            ])
                            ->helperText(
                                __('filament.video_upload.form.fields.role_helper_text')
                            )
                            ->trim(),
                        $this->getPreferredChannelComponent(),
                    ])
                    ->columnSpanFull()
            ]);
    }

    protected function getFileComponent(): FileUpload
    {
        return FileUpload::make('file')
            ->label(__('filament.video_upload.form.fields.file'))
            ->required()
            ->disk('videos')
            ->directory(auth()->id())
            ->visibility('public')
            ->storeFileNamesIn('original_name')
            ->acceptedFileTypes(['video/mp4'])
            ->multiple(false)
            ->moveFiles()
            ->acceptedFileTypes([
                'video/mp4',
                'application/mp4',
                'application/octet-stream',
                'binary/octet-stream',
            ])
            ->mimeTypeMap([
                'mp4' => 'video/mp4',
            ]);
    }

    protected function getDurationComponent(): Hidden
    {
        return Hidden::make('clip.duration')
            ->default(0)
            ->required()
            ->dehydrated()
            ->reactive()
            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                // Falls end_sec noch leer, automatisch übernehmen
                if (blank($get('clip.end_sec')) && (int)$state > 0) {
                    $minutes = floor($state / 60);
                    $seconds = $state % 60;
                    $set('clip.end_sec', sprintf('%02d:%02d', $minutes, $seconds));
                }
            });
    }

    protected function timeFields(): Grid
    {
        return Grid::make(2)
            ->schema([
                TextInput::make('clip.start_sec')
                    ->label(__('filament.video_upload.form.fields.start_sec'))
                    ->required()
                    ->placeholder('mm:ss')
                    ->mask('99:99')
                    ->rule(function (Get $get) {
                        return static function (string $attribute, $value, Closure $fail) use ($get) {
                            $end = $get('clip.end_sec');
                            if ($end !== null && static::toSeconds($value) >= static::toSeconds($end)) {
                                $fail(__('errors.video_upload.error.start_sec_must_be_lower'));
                            }
                        };
                    })
                    ->afterStateHydrated(function (TextInput $component, $state) {
                        if ($state === null) {
                            $state = 0;
                        }
                        $minutes = floor($state / 60);
                        $seconds = $state % 60;
                        $component->state(sprintf('%02d:%02d', $minutes, $seconds));
                    })
                    ->dehydrateStateUsing(fn ($state) => static::toSeconds($state))
                    ->disabled(fn (Get $get) => (int)($get('clip.duration') ?? 0) < 1)
                    ->reactive(),

                TextInput::make('clip.end_sec')
                    ->label(__('filament.video_upload.form.fields.end_sec'))
                    ->required()
                    ->placeholder('mm:ss')
                    ->mask('99:99')
                    ->rule(function (Get $get) {
                        return static function (string $attribute, $value, Closure $fail) use ($get) {
                            $start = $get('clip.start_sec');
                            $duration = $get('clip.duration');
                            $endValue = static::toSeconds($value);

                            if ($start !== null && $endValue <= static::toSeconds($start)) {
                                $fail(__('errors.video_upload.error.end_sec_must_be_greater'));
                            }

                            if ($duration !== null && $endValue > (int)$duration) {
                                $fail(
                                    __(
                                        'errors.video_upload.error.end_sec_cannot_be_greater_than_duration',
                                        [
                                            'duration' => CarbonInterval::seconds($duration)
                                                ->cascade()
                                                ->format('%I:%S'),
                                        ]
                                    )
                                );
                            }
                        };
                    })
                    ->afterStateHydrated(function (TextInput $component, $state, Get $get) {
                        $duration = $get('clip.duration');
                        if (empty($state) && $duration) {
                            $state = $duration;
                        }
                        $minutes = floor($state / 60);
                        $seconds = $state % 60;
                        $component->state(sprintf('%02d:%02d', $minutes, $seconds));
                    })
                    ->dehydrateStateUsing(fn ($state) => static::toSeconds($state))
                    ->disabled(fn (Get $get) => (int)($get('clip.duration') ?? 0) < 1)
                    ->reactive(),
            ]);
    }

    /**
     * Optional wish for the channel the video should be offered to first.
     *
     * @return Select
     */
    protected function getPreferredChannelComponent(): Select
    {
        $channels = app(UploadTargetChannelService::class)
            ->getSelectableChannels($this->getUploadTeam());

        return Select::make('clip.preferred_channel_id')
            ->label(__('filament.video_upload.form.fields.preferred_channel'))
            ->helperText(__('filament.video_upload.form.fields.preferred_channel_helper_text'))
            ->options($channels->pluck('name', 'id')->all())
            ->searchable()
            ->native(false)
            ->visible($channels->isNotEmpty());
    }

    /** What the video shows, chosen from the list of the administrators. */
    protected function getCategoriesComponent(): Select
    {
        $options = app(EventCategoryRepository::class)->options();

        return Select::make('clip.categories')
            ->label(__('event_categories.plural'))
            ->helperText(__('event_categories.hints.upload'))
            ->multiple()
            ->options($options)
            ->visible($options !== []);
    }

    /**
     * The team the uploaded video belongs to, which also scopes the selectable channels.
     *
     * @return Team|null
     */
    protected function getUploadTeam(): ?Team
    {
        $user = auth()->user();
        $tenant = Filament::getTenant();
        $teams = app(TeamRepository::class);

        // uploads belong to the team the member is working in, so a family team shares them
        return $tenant instanceof Team && $teams->canAccessTeam($user, $tenant)
            ? $tenant
            : $teams->getWorkingTeamForUser($user);
    }

    protected function getClipSelectorComponent(): View
    {
        return View::make('filament.forms.components.clip-selector')
            ->dehydrated(false);
    }

    protected static function toSeconds($state): int
    {
        if (preg_match('/^(\d+):(\d{1,2})$/', $state, $matches)) {
            return ((int)$matches[1] * 60) + (int)$matches[2];
        }
        return (int)$state;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $filePath = $data['file'];
        $disk = Storage::disk('videos');
        $data['path'] = $filePath;
        $data['disk'] = 'videos';
        $data['bytes'] = $disk->size($filePath);
        $data['ext'] = strtoupper(Str::afterLast($data['original_name'], '.'));

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        $team = $this->getUploadTeam();
        $data['team_id'] = $team?->getKey();
        $model = parent::handleRecordCreation($data);
        $data['clip']['video_id'] = $model->getKey();
        $data['clip']['user_id'] = auth()->id();
        $data['clip']['submitted_by'] = app(SubmitterNameService::class)->forUpload($user, $team);
        $categoryIds = $data['clip']['categories'] ?? [];
        unset($data['clip']['categories']);
        $clips = app(ClipRepository::class);
        $clips->syncCategories($clips->create($this->applyPreferredChannel($data['clip'], $team)), $categoryIds);
        return $model;
    }

    /**
     * Keep only a preferred channel the uploader may actually target and note its name.
     *
     * @param array<string, mixed> $clipData
     * @param Team|null $team
     * @return array<string, mixed>
     */
    protected function applyPreferredChannel(array $clipData, ?Team $team): array
    {
        $channel = app(UploadTargetChannelService::class)
            ->resolveSelection($team, $clipData['preferred_channel_id'] ?? null);

        $clipData['preferred_channel_id'] = $channel?->getKey();
        $clipData['preferred_channel'] = $channel?->getAttribute('name');

        return $clipData;
    }

    protected function afterCreate(): void
    {
        /**
         * @var Video $record
         */
        $record = $this->record;
        VideoQueuedForIngest::dispatch($record, auth()->user());
    }
}
