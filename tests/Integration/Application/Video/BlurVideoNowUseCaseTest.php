<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Video;

use App\Application\Video\BlurVideoNowUseCase;
use App\Enum\ProcessingStatusEnum;
use App\Enum\StatusEnum;
use App\Enum\Video\DeliveredVersionEnum;
use App\Exceptions\Censor\VideoCensorException;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Download;
use App\Models\User;
use App\Models\Video;
use App\Notifications\VideoVersionSwitchedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;
use Tests\Support\Censor\UsesCensorProcessTrait;

/**
 * A submitter can ask for the plates to be blurred after the upload as well, and keeps the
 * original beside the blurred copy.
 */
final class BlurVideoNowUseCaseTest extends DatabaseTestCase
{
    use UsesCensorProcessTrait;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        $this->configureCensorProcess();

        Storage::fake('public');
        config()->set('preview.default_disk', 'public');
    }

    public function testTheBlurredCopyBecomesTheFileThatIsHandedOut(): void
    {
        $video = $this->readyVideo();

        app(BlurVideoNowUseCase::class)->handle($video);

        $video->refresh();
        self::assertSame('videos/clip_blurred.mp4', $video->path);
        self::assertSame('videos/clip.mp4', $video->source_path);
        self::assertSame(DeliveredVersionEnum::BLURRED, $video->delivered_version);
        self::assertTrue((bool)$video->censor_requested);
        $this->censorProcess->assertTransformed(
            Storage::disk('local')->path($video->source_path),
            Storage::disk('local')->path($video->path)
        );
    }

    public function testAChannelThatDownloadedItIsTold(): void
    {
        $video = $this->readyVideo();
        $channel = Channel::factory()->create();
        $operator = User::factory()->create();
        $channel->channelUsers()->attach($operator->getKey(), ['is_user_verified' => true]);
        $assignment = Assignment::factory()->forVideo($video)->forChannel($channel)
            ->create(['status' => StatusEnum::PICKEDUP->value]);
        Download::factory()->forAssignment($assignment)->create();

        app(BlurVideoNowUseCase::class)->handle($video);

        Notification::assertSentTo($operator, VideoVersionSwitchedNotification::class);
    }

    public function testAVideoThatAlreadyCarriesBothVersionsIsRefused(): void
    {
        $video = $this->readyVideo();
        $video->update(['source_path' => 'videos/original.mp4']);

        $this->expectException(VideoCensorException::class);

        app(BlurVideoNowUseCase::class)->handle($video->refresh());
    }

    public function testAVideoThatIsNotReadyIsRefused(): void
    {
        $video = $this->readyVideo();
        $video->update(['processing_status' => ProcessingStatusEnum::Pending]);

        $this->expectException(VideoCensorException::class);

        app(BlurVideoNowUseCase::class)->handle($video->refresh());
    }

    public function testWithoutTheToolingNothingHappens(): void
    {
        $video = $this->readyVideo();
        $this->configureCensorProcess(available: false);

        $this->expectException(VideoCensorException::class);

        app(BlurVideoNowUseCase::class)->handle($video);
    }

    public function testTheRequestIsWrittenToTheActivityLog(): void
    {
        $video = $this->readyVideo();

        app(BlurVideoNowUseCase::class)->handle($video, User::factory()->create());

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'videos',
            'description' => 'Number plates blurred on request',
            'subject_id' => $video->getKey(),
        ]);
    }

    public function testExtensionlessVideosCanBeBlurredOnRequest(): void
    {
        $video = $this->readyVideo();
        Storage::disk('local')->move($video->path, 'videos/clip');
        $video->update(['path' => 'videos/clip']);

        app(BlurVideoNowUseCase::class)->handle($video);

        self::assertSame('videos/clip_blurred', $video->refresh()->path);
        self::assertSame('videos/clip', $video->source_path);
    }

    private function readyVideo(): Video
    {
        $video = Video::factory()->create([
            'disk' => 'local',
            'path' => 'videos/clip.mp4',
            'processing_status' => ProcessingStatusEnum::Completed,
        ]);
        Clip::factory()->forVideo($video)->create(['start_sec' => 0, 'end_sec' => 1]);
        Storage::disk('local')->put(
            $video->path,
            file_get_contents(base_path('tests/Fixtures/Inbox/Videos/standalone.mp4'))
        );

        return $video;
    }
}
