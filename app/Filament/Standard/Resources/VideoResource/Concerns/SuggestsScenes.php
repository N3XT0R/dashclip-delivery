<?php

declare(strict_types=1);

namespace App\Filament\Standard\Resources\VideoResource\Concerns;

use App\Exceptions\Video\SceneAnalysisException;
use App\Services\Video\Scene\SceneSuggestionService;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Log;
use Livewire\Features\SupportFileUploads\FileNotPreviewableException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Optional scene suggestions in the upload form: the uploaded file is analysed on request and
 * each proposal can be played, applied to the clip range or dismissed. The manual selection
 * always stays available.
 *
 * @property array<string, mixed> $data
 */
trait SuggestsScenes
{
    /** @var list<array{start: int, end: int, score: float}> */
    public array $sceneSuggestions = [];

    public ?int $sceneAnalysisMs = null;

    public ?string $sceneAnalysisNotice = null;

    protected function getSceneSuggestionComponent(): Group
    {
        return Group::make([
            Actions::make([
                Action::make('suggestScenes')
                    ->label(__('scene_suggestions.action'))
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('gray')
                    ->action(fn () => $this->suggestScenes()),
            ]),
            View::make('filament.forms.components.scene-suggestions')->dehydrated(false),
        ])
            ->visible(fn (Get $get): bool => (int) ($get('clip.duration') ?? 0) > 0)
            ->columnSpanFull();
    }

    public function suggestScenes(): void
    {
        $this->sceneSuggestions = [];
        $this->sceneAnalysisMs = null;
        $this->sceneAnalysisNotice = null;

        $file = $this->uploadedVideoFile();
        if ($file === null) {
            $this->sceneAnalysisNotice = __('scene_suggestions.no_file');

            return;
        }

        $started = hrtime(true);
        try {
            $suggestions = app(SceneSuggestionService::class)->suggest(
                $file->getRealPath(),
                (int) ($this->data['clip']['duration'] ?? 0),
            );
        } catch (SceneAnalysisException $exception) {
            Log::warning('Scene suggestions failed', ['reason' => $exception->getMessage()]);
            $this->sceneAnalysisNotice = __('scene_suggestions.failed');

            return;
        }

        $this->sceneAnalysisMs = (int) ((hrtime(true) - $started) / 1_000_000);
        $this->sceneSuggestions = array_map(static fn ($suggestion): array => $suggestion->toArray(), $suggestions);
        if ($this->sceneSuggestions === []) {
            $this->sceneAnalysisNotice = __('scene_suggestions.none');
        }
    }

    public function applySceneSuggestion(int $index): void
    {
        $suggestion = $this->sceneSuggestions[$index] ?? null;
        if ($suggestion === null) {
            return;
        }

        $this->data['clip']['start_sec'] = self::formatSceneTime($suggestion['start']);
        $this->data['clip']['end_sec'] = self::formatSceneTime($suggestion['end']);
    }

    public function dismissSceneSuggestion(int $index): void
    {
        unset($this->sceneSuggestions[$index]);
        $this->sceneSuggestions = array_values($this->sceneSuggestions);
    }

    /**
     * Address under which the browser can play the uploaded file, when the upload supports it.
     */
    public function sceneSuggestionPreviewUrl(): ?string
    {
        try {
            return $this->uploadedVideoFile()?->temporaryUrl();
        } catch (FileNotPreviewableException) {
            return null;
        }
    }

    public static function formatSceneTime(int $seconds): string
    {
        return sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    private function uploadedVideoFile(): ?TemporaryUploadedFile
    {
        foreach ((array) ($this->data['file'] ?? []) as $file) {
            if ($file instanceof TemporaryUploadedFile) {
                return $file;
            }
        }

        return null;
    }
}
