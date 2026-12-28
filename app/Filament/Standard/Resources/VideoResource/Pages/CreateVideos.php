<?php

declare(strict_types=1);

namespace App\Filament\Standard\Resources\VideoResource\Pages;

use App\Application\Video\UploadVideoBatchUseCase;
use App\Constants\Config\UploadBatchConfigEntry;
use App\DTO\Video\BatchVideoDto;
use App\Exceptions\Video\SceneAnalysisException;
use App\Facades\Cfg;
use App\Filament\Standard\Resources\VideoResource;
use App\Filament\Standard\Resources\VideoResource\Schemas\BatchVideoForm;
use App\Models\Team;
use App\Models\User;
use App\Repository\TeamRepository;
use App\Services\Channel\UploadTargetChannelService;
use App\Services\Video\Quality\VideoFileInfoService;
use App\Services\Video\Scene\SceneSuggestionService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Log;
use Livewire\Features\SupportFileUploads\FileNotPreviewableException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Uploads several videos in one go: shared details once, range and note per video.
 *
 * @property-read Schema $form
 */
final class CreateVideos extends Page
{
    protected static string $resource = VideoResource::class;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<string, array<string, string>> suggested ranges by video */
    public array $scenes = [];

    public function mount(): void
    {
        abort_unless(VideoResource::canCreate(), 403);
        $this->form->fill();
    }

    public function getTitle(): string|Htmlable
    {
        return __('upload_batch.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('filament.video_upload.subheading');
    }

    public function form(Schema $schema): Schema
    {
        $fields = new BatchVideoForm(
            $this->limit(UploadBatchConfigEntry::MAX_FILES, UploadBatchConfigEntry::DEFAULT_MAX_FILES),
            $this->limit(UploadBatchConfigEntry::MAX_MEGABYTES, UploadBatchConfigEntry::DEFAULT_MAX_MEGABYTES),
            app(UploadTargetChannelService::class)->getSelectableChannels($this->team())->pluck('name', 'id')->all(),
        );

        return $schema->statePath('data')->components($fields->components());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('submit')
                ->footer([
                    Actions::make([
                        Action::make('submit')->label(__('upload_batch.submit'))->submit('form'),
                    ]),
                ]),
        ]);
    }

    /** Keep one block per uploaded file; details already entered stay. */
    public function syncVideos(): void
    {
        $videos = [];
        foreach ($this->files() as $key => $file) {
            $videos[$key] = $this->data['videos'][$key] ?? $this->newVideo($key, $file);
        }

        $this->data['videos'] = $videos;
        $this->scenes = array_intersect_key($this->scenes, $videos);
    }

    public function suggestScenes(string $key): void
    {
        $file = $this->files()[$key] ?? null;
        if ($file === null) {
            return;
        }

        try {
            $suggestions = app(SceneSuggestionService::class)
                ->suggest($file->getRealPath(), (int) ($this->data['videos'][$key]['duration'] ?? 0));
        } catch (SceneAnalysisException $exception) {
            Log::warning('Scene suggestions failed', ['reason' => $exception->getMessage()]);
            Notification::make()->warning()->title(__('scene_suggestions.failed'))->send();

            return;
        }

        $this->scenes[$key] = [];
        foreach ($suggestions as $suggestion) {
            $range = [self::formatSceneTime($suggestion->start), self::formatSceneTime($suggestion->end)];
            $this->scenes[$key][implode('-', $range)] = implode(' – ', $range);
        }
        if ($suggestions === []) {
            Notification::make()->info()->title(__('scene_suggestions.none'))->send();
        }
    }

    /**
     * @return array<string, string>
     */
    public function sceneOptions(string $key): array
    {
        return $this->scenes[$key] ?? [];
    }

    /** Address under which the browser can play the uploaded file, when the upload supports it. */
    public function previewUrl(string $key): ?string
    {
        try {
            return ($this->files()[$key] ?? null)?->temporaryUrl();
        } catch (FileNotPreviewableException) {
            return null;
        }
    }

    public function uploadedBytes(): int
    {
        return array_sum(array_map(
            static fn (TemporaryUploadedFile $file): int => (int) $file->getSize(),
            $this->files(),
        ));
    }

    public function submit(UploadVideoBatchUseCase $uploads): void
    {
        abort_unless(VideoResource::canCreate(), 403);
        $data = $this->form->getState();
        $files = $this->files();
        $videos = [];
        foreach ($data['videos'] ?? [] as $video) {
            if (isset($files[$video['key']])) {
                $videos[$video['key']] = $this->batchVideo($files[$video['key']], $video, $data);
            }
        }

        /** @var User $user */
        $user = auth()->user();
        $failed = $uploads->handle($videos, $user, $this->team());

        if (count($videos) > count($failed)) {
            Notification::make()->success()
                ->title(trans_choice('upload_batch.submitted', count($videos) - count($failed)))
                ->send();
        }
        if ($failed === []) {
            $this->redirect(VideoResource::getUrl());

            return;
        }

        // only what failed stays in the form, so a second try does not submit the others again
        $this->data['files'] = array_intersect_key($files, array_flip($failed));
        $this->syncVideos();
        Notification::make()->danger()->persistent()
            ->title(trans_choice('upload_batch.failed', count($failed)))
            ->send();
    }

    public static function formatSceneTime(int $seconds): string
    {
        return sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    /** Seconds of "mm:ss". */
    public static function seconds(string $time): int
    {
        [$minutes, $seconds] = array_map(intval(...), explode(':', $time . ':0'));

        return 60 * $minutes + $seconds;
    }

    /**
     * @param array<string, mixed> $video details of this video
     * @param array<string, mixed> $common details for all videos
     */
    private function batchVideo(TemporaryUploadedFile $file, array $video, array $common): BatchVideoDto
    {
        return new BatchVideoDto(
            $file,
            self::seconds($video['start_sec']),
            self::seconds($video['end_sec']),
            $video['note'] ?? null,
            $video['bundle_key'] ?? null,
            ($video['role'] ?? null) ?: ($common['common_role'] ?? null),
            ($video['preferred_channel_id'] ?? null) ?: ($common['common_preferred_channel_id'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function newVideo(string $key, TemporaryUploadedFile $file): array
    {
        $duration = (int) floor(app(VideoFileInfoService::class)->read($file->getRealPath())?->seconds ?? 0);

        return [
            'key' => $key,
            'name' => $file->getClientOriginalName(),
            'duration' => $duration,
            'start_sec' => self::formatSceneTime(0),
            'end_sec' => $duration > 0 ? self::formatSceneTime($duration) : null,
            'note' => null,
            'role' => null,
            'preferred_channel_id' => null,
            'bundle_key' => null,
        ];
    }

    /**
     * @return array<string, TemporaryUploadedFile>
     */
    private function files(): array
    {
        return array_filter(
            (array) ($this->data['files'] ?? []),
            static fn (mixed $file): bool => $file instanceof TemporaryUploadedFile,
        );
    }

    private function limit(string $key, int $default): int
    {
        return max(1, (int) Cfg::get($key, 'default', $default));
    }

    /** The team the member is working in; uploads belong to it. */
    private function team(): ?Team
    {
        /** @var User $user */
        $user = auth()->user();
        $tenant = Filament::getTenant();
        $teams = app(TeamRepository::class);

        return $tenant instanceof Team && $teams->canAccessTeam($user, $tenant)
            ? $tenant
            : $teams->getWorkingTeamForUser($user);
    }
}
