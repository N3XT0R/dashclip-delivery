<?php

declare(strict_types=1);

namespace Tests\Integration\Pipelines\Ingest;

use App\Constants\Config\CensorConfigEntry;
use App\Enum\Ingest\IngestStepEnum;
use App\Enum\ProcessingStatusEnum;
use App\Events\Ingest\VideoCompleted;
use App\Events\Ingest\VideoFailed;
use App\Exceptions\Censor\VideoCensorException;
use App\Models\Assignment;
use App\Models\Video;
use App\Pipelines\Ingest\Context\IngestContext;
use App\Pipelines\Ingest\IngestPipeline;
use App\Pipelines\Ingest\Step\CensorVideoStep;
use App\Services\Censor\VideoCensorInterface;
use App\Services\Contracts\ConfigServiceInterface;
use App\Services\Ingest\IngestStateService;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\DatabaseTestCase;
use Tests\Support\Censor\UsesCensorProcessTrait;

/** Exercises the actual process boundary and persisted pipeline failure/retry state, not ONNX. */
final class CensorVideoPipelineTest extends DatabaseTestCase
{
    use UsesCensorProcessTrait;

    #[TestWith(['error'])]
    #[TestWith(['timeout'])]
    #[TestWith(['unavailable'])]
    public function testRequestedProcessingFailsWithoutCompletionOrOfferAndCanRetry(string $failure): void
    {
        $this->configureCensorProcess(
            available: $failure !== 'unavailable',
            mode: $failure === 'timeout' ? 'timeout' : 'normal'
        );
        $disk = $this->censorProcess->disk;
        $root = $disk->path('');
        $fixture = $this->censorProcess->fixture();
        $disk->put('input.mp4', $failure === 'error' ? substr($fixture, 0, 16) : $fixture);
        config()->set('filesystems.disks.censor-test', ['driver' => 'local', 'root' => $root]);
        $config = $this->app->make(ConfigServiceInterface::class);
        $config->set(CensorConfigEntry::TIMEOUT, 2, 'censor', 'int');
        $video = Video::factory()->create([
            'disk' => 'censor-test', 'path' => 'input.mp4', 'censor_requested' => true,
        ]);
        $state = $this->app->make(IngestStateService::class);
        $state->markStepCompleted($video, IngestStepEnum::LookupAndUpdateVideoHash);
        Event::fake([VideoCompleted::class, VideoFailed::class]);

        try {
            $this->app->forgetInstance(VideoCensorInterface::class);
            $pipeline = new IngestPipeline([$this->app->make(CensorVideoStep::class)], $state);
            try {
                $pipeline->handle(new IngestContext($video));
                self::fail('Requested processing must not fall back to the original.');
            } catch (VideoCensorException) {
                self::assertSame(ProcessingStatusEnum::Failed, $video->refresh()->processing_status);
                self::assertNull($video->source_path);
                self::assertSame('input.mp4', $video->path);
                self::assertSame(0, Assignment::query()->where('video_id', $video->getKey())->count());
                Event::assertDispatched(VideoFailed::class);
                Event::assertNotDispatched(VideoCompleted::class);
            }

            if ($failure === 'timeout') {
                $this->censorProcess->assertStopped($disk->path('input_blurred.mp4'));
            }
            $this->configureCensorProcess();
            $config->set(CensorConfigEntry::TIMEOUT, 60, 'censor', 'int');
            $disk->put('input.mp4', $fixture);
            $pipeline = new IngestPipeline([$this->app->make(CensorVideoStep::class)], $state);
            $pipeline->handle(new IngestContext($video->refresh()));

            self::assertSame(ProcessingStatusEnum::Completed, $video->refresh()->processing_status);
            self::assertTrue($video->hasBlurredPlates());
            self::assertSame($fixture, $disk->get($video->source_path));
            $this->censorProcess->assertTransformed($disk->path($video->source_path), $disk->path($video->path));
            Event::assertDispatched(VideoCompleted::class);
        } finally {
            $disk->deleteDirectory('');
        }
    }
}
