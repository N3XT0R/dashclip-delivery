<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Video;

use App\Application\Video\MarkDistributedVideosDeletedUseCase;
use App\Application\Video\ResubmitVideoUseCase;
use App\Enum\ProcessingStatusEnum;
use App\Enum\StatusEnum;
use App\Enum\Video\VideoResubmissionStateEnum;
use App\Exceptions\Video\VideoNotResubmittableException;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\ChannelVideoBlock;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoResubmission;
use App\Services\AssignmentDistributor;
use App\Services\Video\VideoResubmissionService;
use App\Services\VideoTimelineService;
use Illuminate\Support\Carbon;
use Tests\DatabaseTestCase;

final class VideoResubmissionServiceTest extends DatabaseTestCase
{
    private User $submitter;

    private Channel $downloader;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 10:00:00');
        Channel::query()->delete();
        $this->submitter = User::factory()->create();
        $this->downloader = Channel::factory()->create(['weekly_quota' => 5]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testAllowsAFinishedVideoWithAChannelLeft(): void
    {
        Channel::factory()->create(['weekly_quota' => 5]);
        $blocked = Channel::factory()->create(['weekly_quota' => 5]);
        $video = $this->finishedVideo();
        ChannelVideoBlock::factory()->create([
            'channel_id' => $blocked->getKey(),
            'video_id' => $video->getKey(),
            'until' => now()->addWeek(),
        ]);

        $check = $this->rules()->check($video, $this->submitter);

        self::assertSame(VideoResubmissionStateEnum::ALLOWED, $check->state);
        self::assertSame(1, $check->openChannels);
    }

    public function testAnExpiredOfferWithARoundLeftKeepsItsChannelOpen(): void
    {
        $video = $this->finishedVideo(StatusEnum::EXPIRED);

        self::assertSame(1, $this->rules()->check($video, $this->submitter)->openChannels);
    }

    public function testNamesTheRuleThatPreventsIt(): void
    {
        $finished = $this->finishedVideo();
        self::assertSame(VideoResubmissionStateEnum::NOT_PERMITTED, $this->rules()->check($finished, User::factory()->create())->state);
        self::assertSame(VideoResubmissionStateEnum::NO_CHANNEL_LEFT, $this->rules()->check($finished, $this->submitter)->state);

        $running = Video::factory()->withClips(1, $this->submitter)->create();
        self::assertSame(VideoResubmissionStateEnum::STILL_IN_DISTRIBUTION, $this->rules()->check($running, $this->submitter)->state);

        $deleted = Video::factory()->withClips(1, $this->submitter)->create();
        $deleted->delete();
        self::assertSame(VideoResubmissionStateEnum::NEVER_DISTRIBUTED, $this->rules()->check($deleted, $this->submitter)->state);

        $purged = $this->finishedVideo();
        $purged->forceFill(['processing_status' => ProcessingStatusEnum::Deleted])->saveQuietly();
        self::assertSame(VideoResubmissionStateEnum::FILES_REMOVED, $this->rules()->check($purged, $this->submitter)->state);

        $recent = $this->finishedVideo(StatusEnum::PICKEDUP, now()->subWeeks(2));
        $waiting = $this->rules()->check($recent, $this->submitter);
        self::assertSame(VideoResubmissionStateEnum::WAITING_PERIOD, $waiting->state);
        self::assertStringContainsString('03.01.2027', $waiting->message());

        $returnedRecently = $this->finishedVideo(StatusEnum::REJECTED, now()->subWeek());
        self::assertSame(VideoResubmissionStateEnum::WAITING_PERIOD, $this->rules()->check($returnedRecently, $this->submitter)->state);

        $returned = $this->finishedVideo(StatusEnum::REJECTED);
        VideoResubmission::factory()->create(['video_id' => $returned->getKey()]);
        self::assertSame(VideoResubmissionStateEnum::ALREADY_RESUBMITTED, $this->rules()->check($returned, $this->submitter)->state);
    }

    public function testAResubmissionIsOfferedOnceToAnotherChannelAndKeepsTheHistory(): void
    {
        $other = Channel::factory()->create(['weekly_quota' => 5]);
        $video = $this->finishedVideo();
        $finishedAt = $video->deleted_at->toDateTimeString();

        $resubmission = $this->app->make(ResubmitVideoUseCase::class)->handle($video, $this->submitter);

        self::assertFalse($video->refresh()->trashed());
        self::assertSame($finishedAt, $resubmission->finished_at->toDateTimeString());
        $this->app->make(MarkDistributedVideosDeletedUseCase::class)->handle();
        self::assertFalse($video->refresh()->trashed());

        $this->app->make(AssignmentDistributor::class)->distribute();

        self::assertSame(
            [$this->downloader->getKey() => StatusEnum::PICKEDUP->value, $other->getKey() => StatusEnum::QUEUED->value],
            $video->assignments()->orderBy('channel_id')->pluck('status', 'channel_id')->all(),
        );
        self::assertNotNull($resubmission->refresh()->offered_at);
        self::assertTrue($resubmission->video->is($video));
        self::assertTrue($resubmission->user->is($this->submitter));
        $events = array_column($this->app->make(VideoTimelineService::class)->history($video->refresh()), 'event');
        self::assertContains(__('video_timeline.resubmitted'), $events);
        self::assertContains(__('status.distribution_status.finished'), $events);
    }

    public function testARefusedResubmissionChangesNothing(): void
    {
        $video = $this->finishedVideo();

        try {
            $this->app->make(ResubmitVideoUseCase::class)->handle($video, $this->submitter);
            self::fail('The resubmission should have been refused.');
        } catch (VideoNotResubmittableException $exception) {
            self::assertSame(VideoResubmissionStateEnum::NO_CHANNEL_LEFT, $exception->check->state);
        }

        self::assertTrue($video->refresh()->trashed());
        $this->assertDatabaseCount('video_resubmissions', 0);
    }

    private function finishedVideo(StatusEnum $status = StatusEnum::PICKEDUP, ?Carbon $offerEnd = null): Video
    {
        $video = Video::factory()->withClips(1, $this->submitter)->create([
            'processing_status' => ProcessingStatusEnum::Completed,
        ]);
        $offer = Assignment::factory()->create([
            'video_id' => $video->getKey(),
            'channel_id' => $this->downloader->getKey(),
            'status' => $status->value,
            'expires_at' => $offerEnd ?? now()->subWeeks(5),
        ]);
        $offer->forceFill(['updated_at' => $offerEnd ?? now()->subWeeks(5)])->saveQuietly();
        $video->delete();

        return $video;
    }

    private function rules(): VideoResubmissionService
    {
        return $this->app->make(VideoResubmissionService::class);
    }
}
