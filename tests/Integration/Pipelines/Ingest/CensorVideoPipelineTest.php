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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\DatabaseTestCase;

/** Exercises the actual process boundary and persisted pipeline failure/retry state, not ONNX. */
final class CensorVideoPipelineTest extends DatabaseTestCase
{
    #[TestWith(['error'])]
    #[TestWith(['timeout'])]
    #[TestWith(['unavailable'])]
    public function testRequestedProcessingFailsWithoutCompletionOrOfferAndCanRetry(string $failure): void
    {
        $root = storage_path('framework/testing/censor-pipeline-'.Str::uuid());
        $disk = Storage::build(['driver' => 'local', 'root' => $root]);
        $disk->put('model', 'process-boundary-test');
        $disk->put('input.mp4', 'original');
        $disk->put('process.php', $failure === 'timeout' ? '<?php sleep(3);' : '<?php exit(1);');
        config()->set('filesystems.disks.censor-test', ['driver' => 'local', 'root' => $root]);
        config()->set('censor', [
            'enabled' => $failure !== 'unavailable', 'python' => PHP_BINARY,
            'script' => $root.'/process.php', 'model' => $root.'/model',
        ]);
        $config = $this->app->make(ConfigServiceInterface::class);
        $config->set(CensorConfigEntry::ENABLED, true, 'censor', 'bool');
        $config->set(CensorConfigEntry::TIMEOUT, 1, 'censor', 'int');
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
                self::assertSame(0, Assignment::query()->where('video_id', $video->id)->count());
                Event::assertDispatched(VideoFailed::class);
                Event::assertNotDispatched(VideoCompleted::class);
            }

            $disk->put('process.php', '<?php $args = getopt("", ["output:", "input:", "model:", "columns:", "rows:", "frame-step:", "confidence:", "margin:", "threads:"]); file_put_contents($args["output"], "processed"); echo "{}";');
            config()->set('censor.enabled', true);
            $this->app->forgetInstance(VideoCensorInterface::class);
            $pipeline = new IngestPipeline([$this->app->make(CensorVideoStep::class)], $state);
            $pipeline->handle(new IngestContext($video->refresh()));

            self::assertSame(ProcessingStatusEnum::Completed, $video->refresh()->processing_status);
            self::assertTrue($video->hasBlurredPlates());
            self::assertSame('processed', $disk->get($video->path));
            self::assertSame('original', $disk->get($video->source_path));
            Event::assertDispatched(VideoCompleted::class);
        } finally {
            $disk->deleteDirectory('');
        }
    }
}
