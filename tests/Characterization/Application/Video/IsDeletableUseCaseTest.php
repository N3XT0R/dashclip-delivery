<?php

declare(strict_types=1);

namespace Tests\Characterization\Application\Video;

use App\Application\Video\IsDeletableUseCase;
use App\Enum\StatusEnum;
use App\Models\Assignment;
use App\Models\Video;
use Illuminate\Support\Carbon;
use Tests\DatabaseTestCase;

/**
 * Pins the deletability rule before the use case trusts the preloaded downloaded offers count of the
 * submitter video list.
 */
final class IsDeletableUseCaseTest extends DatabaseTestCase
{
    private IsDeletableUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 12:00:00');
        $this->useCase = $this->app->make(IsDeletableUseCase::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testMissingVideoIsNotDeletable(): void
    {
        self::assertFalse($this->useCase->handle(null));
    }

    public function testVideoWithoutOffersIsDeletable(): void
    {
        self::assertTrue($this->useCase->handle(Video::factory()->create()));
    }

    public function testVideoWithAnActiveOfferIsNotDeletable(): void
    {
        $video = $this->videoWithOffer(StatusEnum::NOTIFIED, now()->addDay());

        self::assertFalse($this->useCase->handle($video));
    }

    public function testVideoWithOnlyAnExpiredOfferIsDeletable(): void
    {
        $video = $this->videoWithOffer(StatusEnum::NOTIFIED, now()->subDay());

        self::assertTrue($this->useCase->handle($video));
    }

    public function testVideoWithADownloadedOfferIsNotDeletable(): void
    {
        $video = $this->videoWithOffer(StatusEnum::PICKEDUP, null);

        self::assertFalse($this->useCase->handle($video));
    }

    public function testPreloadedActiveOfferCountIsTrusted(): void
    {
        $video = $this->videoWithOffer(StatusEnum::NOTIFIED, now()->addDay());
        $video->setAttribute('available_assignments_count', 0);

        self::assertTrue($this->useCase->handle($video));
    }

    public function testPreloadedCountsOfTheListAreTrustedTogether(): void
    {
        $video = $this->videoWithOffer(StatusEnum::PICKEDUP, null);
        $video->setAttribute('available_assignments_count', 0);
        $video->setAttribute('downloaded_assignments_count', 1);

        self::assertFalse($this->useCase->handle($video));
    }

    private function videoWithOffer(StatusEnum $status, ?Carbon $expiresAt): Video
    {
        $video = Video::factory()->create();
        Assignment::factory()->forVideo($video)->create(['status' => $status->value, 'expires_at' => $expiresAt]);

        return $video->fresh();
    }
}
