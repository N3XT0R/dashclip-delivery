<?php

declare(strict_types=1);

namespace Tests\Integration\Jobs;

use App\Constants\Config\CensorConfigEntry;
use App\Enum\ProcessingStatusEnum;
use App\Jobs\BlurVideoNowJob;
use App\Models\User;
use App\Models\Video;
use App\Services\Censor\VideoCensorInterface;
use App\Services\Contracts\ConfigServiceInterface;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\DatabaseTestCase;

final class BlurVideoNowJobTest extends DatabaseTestCase
{
    #[TestWith([true, true])]
    #[TestWith([false, true])]
    #[TestWith([true, false])]
    #[TestWith([false, false])]
    public function testTheRequesterIsToldTheProcessingOutcome(bool $available, bool $withActor): void
    {
        $root = storage_path('framework/testing/blur-job-'.Str::uuid());
        $disk = Storage::build(['driver' => 'local', 'root' => $root]);
        $disk->put('model', 'process-boundary-test');
        $disk->put('input.mp4', 'original');
        $disk->put('process.php', '<?php $args = getopt("", ["output:", "input:", "model:", "columns:", "rows:", "frame-step:", "confidence:", "margin:", "threads:"]); file_put_contents($args["output"], "processed"); echo "{}";');
        config()->set('filesystems.disks.blur-job', ['driver' => 'local', 'root' => $root]);
        config()->set('censor', [
            'enabled' => $available, 'python' => PHP_BINARY,
            'script' => $root.'/process.php', 'model' => $root.'/model',
        ]);
        $this->app->make(ConfigServiceInterface::class)->set(CensorConfigEntry::ENABLED, true, 'censor', 'bool');
        $this->app->forgetInstance(VideoCensorInterface::class);
        $video = Video::factory()->create([
            'disk' => 'blur-job', 'path' => 'input.mp4', 'processing_status' => ProcessingStatusEnum::Completed,
        ]);
        $actor = $withActor ? User::factory()->create() : null;
        $job = new BlurVideoNowJob($video->id, $actor?->id);

        try {
            $this->app->call([$job, 'handle']);

            self::assertSame($available, $video->refresh()->hasBlurredPlates());
            self::assertSame(app()->environment().':blur_video_'.$video->id, $job->uniqueId());
            if ($actor !== null) {
                self::assertSame(1, $actor->notifications()->count());
                self::assertSame(
                    __($available ? 'video_versions.blur_done.title' : 'video_versions.blur_failed.title'),
                    $actor->notifications()->firstOrFail()->data['title'],
                );
            } else {
                $this->assertDatabaseCount('notifications', 0);
            }
        } finally {
            $disk->deleteDirectory('');
        }
    }

    public function testARemovedVideoIsIgnored(): void
    {
        $this->app->call([new BlurVideoNowJob(987654321), 'handle']);

        $this->assertDatabaseCount('notifications', 0);
    }
}
