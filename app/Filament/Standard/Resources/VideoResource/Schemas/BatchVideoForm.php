<?php

declare(strict_types=1);

namespace App\Filament\Standard\Resources\VideoResource\Schemas;

use App\Filament\Standard\Resources\VideoResource\Pages\CreateVideos;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;

/**
 * Fields of the upload form for several videos: the files, details for all of them, and one block
 * per video whose own details win.
 */
final readonly class BatchVideoForm
{
    private const int PARALLEL_UPLOADS = 2;

    /**
     * @param array<int, string> $channels selectable preferred channels by id
     */
    public function __construct(
        private int $maxFiles,
        private int $maxMegabytes,
        private array $channels,
    ) {
    }

    /**
     * @return list<Component>
     */
    public function components(): array
    {
        return [
            Section::make(__('upload_batch.files.heading'))
                ->description(__('upload_batch.files.limits', [
                    'files' => $this->maxFiles,
                    'size' => number_format($this->maxMegabytes / 1000, 1, ',', ''),
                ]))
                ->schema([$this->files()]),
            Section::make(__('upload_batch.common.heading'))
                ->description(__('upload_batch.common.description'))
                ->columns(2)
                ->schema([
                    $this->role('common_role'),
                    $this->channel('common_preferred_channel_id'),
                ]),
            $this->videos(),
        ];
    }

    private function files(): FileUpload
    {
        return FileUpload::make('files')
            ->label(__('upload_batch.files.label'))
            ->multiple()
            ->required()
            ->maxFiles($this->maxFiles)
            ->maxParallelUploads(self::PARALLEL_UPLOADS)
            ->acceptedFileTypes(['video/mp4', 'application/mp4', 'application/octet-stream', 'binary/octet-stream'])
            ->mimeTypeMap(['mp4' => 'video/mp4'])
            ->storeFiles(false)
            // the form checks this rule for each file, so the total comes from the page
            ->rule(fn (CreateVideos $livewire): Closure => function (
                string $attribute,
                mixed $value,
                Closure $fail,
            ) use ($livewire): void {
                if ($livewire->uploadedBytes() > $this->maxMegabytes * 1_000_000) {
                    $fail(__('upload_batch.files.too_large'));
                }
            })
            ->live()
            ->afterStateUpdated(static fn (CreateVideos $livewire) => $livewire->syncVideos());
    }

    private function videos(): Repeater
    {
        return Repeater::make('videos')
            ->label(__('upload_batch.videos.heading'))
            ->addable(false)
            ->deletable(false)
            ->reorderable(false)
            ->collapsible()
            ->default([])
            ->visible(static fn (Get $get): bool => (array) $get('videos') !== [])
            ->itemLabel(static fn (array $state): ?string => $state['name'] ?? null)
            ->columns(2)
            ->schema([
                Hidden::make('key'),
                Hidden::make('name'),
                Hidden::make('duration'),
                View::make('filament.forms.components.batch-video-preview')
                    ->viewData(static fn (Get $get, CreateVideos $livewire): array => [
                        'key' => $get('key'),
                        'name' => $get('name'),
                        'url' => $livewire->previewUrl((string) $get('key')),
                    ])
                    ->columnSpanFull(),
                $this->time('start_sec', __('filament.video_upload.form.fields.start_sec')),
                $this->time('end_sec', __('filament.video_upload.form.fields.end_sec'))
                    ->rule(static fn (Get $get): Closure => static function (
                        string $attribute,
                        mixed $value,
                        Closure $fail,
                    ) use ($get): void {
                        $end = CreateVideos::seconds((string) $value);
                        if ($end <= CreateVideos::seconds((string) $get('start_sec'))) {
                            $fail(__('errors.video_upload.error.end_sec_must_be_greater'));
                        } elseif ((int) $get('duration') > 0 && $end > (int) $get('duration')) {
                            $fail(__('errors.video_upload.error.end_sec_cannot_be_greater_than_duration', [
                                'duration' => CreateVideos::formatSceneTime((int) $get('duration')),
                            ]));
                        }
                    }),
                $this->scenes(),
                Textarea::make('note')
                    ->label(__('filament.video_upload.form.fields.note'))
                    ->rows(3)
                    ->trim()
                    ->columnSpanFull(),
                $this->role('role')->helperText(__('upload_batch.videos.overrides')),
                $this->channel('preferred_channel_id')->helperText(__('upload_batch.videos.overrides')),
                TextInput::make('bundle_key')
                    ->label(__('filament.video_upload.form.fields.bundle_key'))
                    ->helperText(__('filament.video_upload.form.fields.bundle_key_helper_text'))
                    ->maxLength(255)
                    ->trim()
                    ->columnSpanFull(),
            ]);
    }

    /** Suggestions are calculated on request, because a long recording takes a while. */
    private function scenes(): Actions
    {
        return Actions::make([
            Action::make('suggestScenes')
                ->label(__('scene_suggestions.action'))
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray')
                ->action(
                    static fn (Get $get, CreateVideos $livewire) => $livewire->suggestScenes((string) $get('key')),
                ),
            Action::make('applyScene')
                ->label(__('scene_suggestions.apply'))
                ->color('gray')
                ->visible(static fn (Get $get, CreateVideos $livewire): bool => $livewire
                    ->sceneOptions((string) $get('key')) !== [])
                ->schema(static fn (Get $get, CreateVideos $livewire): array => [
                    Select::make('scene')
                        ->label(__('upload_batch.videos.scene'))
                        ->options($livewire->sceneOptions((string) $get('key')))
                        ->required(),
                ])
                ->action(static function (array $data, Set $set): void {
                    [$start, $end] = explode('-', (string) $data['scene']);
                    $set('start_sec', $start);
                    $set('end_sec', $end);
                }),
        ])->key('scenes')->columnSpanFull();
    }

    private function time(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->required()->placeholder('mm:ss')->mask('99:99');
    }

    private function role(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__('filament.video_upload.form.fields.role'))
            ->datalist(['F', 'R'])
            ->maxLength(255)
            ->trim();
    }

    private function channel(string $name): Select
    {
        return Select::make($name)
            ->label(__('filament.video_upload.form.fields.preferred_channel'))
            ->options($this->channels)
            ->searchable()
            ->native(false)
            ->visible($this->channels !== []);
    }
}
