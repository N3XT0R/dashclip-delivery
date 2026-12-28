<?php

declare(strict_types=1);

namespace Tests\Integration\Repository;

use App\Enum\StatusEnum;
use App\Exceptions\Video\VideoUnavailableForOfferException;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Video;
use App\Repository\AssignmentRepository;
use Tests\DatabaseTestCase;

final class AssignmentRepositoryCreateTest extends DatabaseTestCase
{
    public function testCreatesTheAssignmentForAnAvailableVideo(): void
    {
        $video = Video::factory()->create();
        $channel = Channel::factory()->create();

        $assignment = app(AssignmentRepository::class)->createAssignment($video, $channel, Batch::factory()->create());

        $this->assertDatabaseHas('assignments', ['id' => $assignment->getKey(), 'video_id' => $video->getKey()]);
    }

    public function testRefusesAVideoThatWasDeletedMeanwhile(): void
    {
        $video = Video::factory()->create();
        Video::query()->whereKey($video->getKey())->first()->delete();

        $this->expectException(VideoUnavailableForOfferException::class);

        app(AssignmentRepository::class)->createAssignment($video, Channel::factory()->create(), Batch::factory()->create());
    }

    public function testWeeklyCountIncludesOffersRepeatedThisWeek(): void
    {
        $repository = app(AssignmentRepository::class);
        $lastWeek = now()->subWeeks(2);
        $channel = Channel::factory()->create();
        $oldBatch = Batch::factory()->create(['started_at' => $lastWeek]);
        $repeated = Assignment::factory()->forChannel($channel)->withBatch($oldBatch)
            ->create(['status' => StatusEnum::EXPIRED->value]);
        $repeatedEarlier = Assignment::factory()->forChannel($channel)->withBatch($oldBatch)
            ->create(['offer_round' => 2]);
        Assignment::query()->whereKey([$repeated->getKey(), $repeatedEarlier->getKey()])
            ->update(['created_at' => $lastWeek]);
        Assignment::factory()->forChannel($channel)->withBatch(Batch::factory()->create())->create();

        $this->assertSame(1, $repository->countAssignmentsByChannelSince(now()->startOfWeek())->get($channel->getKey()));

        $repository->createAssignment($repeated->video, $channel, Batch::factory()->create());

        $this->assertSame(2, $repository->countAssignmentsByChannelSince(now()->startOfWeek())->get($channel->getKey()));
    }
}
