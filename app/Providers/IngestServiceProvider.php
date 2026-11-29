<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enum\Ingest\IngestStepEnum;
use App\Pipelines\Ingest\IngestPipeline;
use App\Pipelines\Ingest\Step\CensorVideoStep;
use App\Pipelines\Ingest\Step\GeneratePreviewForVideoClipsStep;
use App\Pipelines\Ingest\Step\IngestStepInterface;
use App\Pipelines\Ingest\Step\LookupAndUpdateVideoHashStep;
use App\Pipelines\Ingest\Step\UploadVideoToDropboxStep;
use App\Pipelines\Ingest\Step\ValidateInputFileStep;
use App\Services\Censor\PythonVideoCensorService;
use App\Services\Censor\CensorSettingsService;
use App\Services\Censor\VideoCensorInterface;
use App\Services\Ingest\IngestStateService;
use Illuminate\Support\ServiceProvider;

final class IngestServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(VideoCensorInterface::class, fn (): VideoCensorInterface
            => new PythonVideoCensorService((array)config('censor'), $this->app->make(CensorSettingsService::class)));

        $this->app->bind(IngestPipeline::class, function ($app) {
            $steps = collect($app->tagged('ingest.step'))
                ->sortBy(fn (IngestStepInterface $step) => array_search(
                    $step->name()->value,
                    array_map(fn ($s) => $s->value, IngestStepEnum::order()),
                    true
                ))
                ->values()
                ->all();

            return new IngestPipeline(
                steps: $steps,
                ingestStateService: $app->make(IngestStateService::class),
            );
        });
    }

    public function boot(): void
    {
        $this->app->tag([
            ValidateInputFileStep::class,
            LookupAndUpdateVideoHashStep::class,
            CensorVideoStep::class,
            GeneratePreviewForVideoClipsStep::class,
            UploadVideoToDropboxStep::class,
        ], 'ingest.step');
    }
}
