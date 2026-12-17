<?php

declare(strict_types=1);

namespace Tests\Integration\Jobs;

use App\Enum\ProcessingStatusEnum;
use App\Jobs\BlurVideoNowJob;
use App\Models\User;
use App\Models\Video;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\DatabaseTestCase;
use Tests\Support\Censor\UsesCensorProcessTrait;

final class BlurVideoNowJobTest extends DatabaseTestCase
{
    use UsesCensorProcessTrait;

    #[TestWith([true, true])]
    #[TestWith([false, true])]
    #[TestWith([true, false])]
    #[TestWith([false, false])]
    public function testTheRequesterIsToldTheProcessingOutcome(bool $available, bool $withActor): void
    {
        $this->configureCensorProcess(available: $available);
        $disk = $this->censorProcess->disk;
        $root = $disk->path('');
        $disk->put('input.mp4', $this->censorProcess->fixture());
        config()->set('filesystems.disks.blur-job', ['driver' => 'local', 'root' => $root]);
        $video = Video::factory()->create([
            'disk' => 'blur-job', 'path' => 'input.mp4', 'processing_status' => ProcessingStatusEnum::Completed,
        ]);
        $actor = $withActor ? User::factory()->create() : null;
        $job = new BlurVideoNowJob($video->getKey(), $actor?->getKey());

        try {
            $this->app->call([$job, 'handle']);

            self::assertSame($available, $video->refresh()->hasBlurredPlates());
            if ($available) {
                $this->censorProcess->assertTransformed($disk->path($video->source_path), $disk->path($video->path));
            }
            self::assertSame(app()->environment().':blur_video_'.$video->getKey(), $job->uniqueId());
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
