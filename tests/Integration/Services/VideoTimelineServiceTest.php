<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Enum\StatusEnum;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Video;
use App\Repository\AssignmentRepository;
use App\Services\AssignmentService;
use App\Services\VideoTimelineService;
use Illuminate\Support\Carbon;
use Tests\DatabaseTestCase;

final class VideoTimelineServiceTest extends DatabaseTestCase
{
    private VideoTimelineService $timeline;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-10-12 08:00:00'));
        $this->timeline = $this->app->make(VideoTimelineService::class);
    }

    public function testReopenedOffersKeepTheirOwnDatesAndReturnsAppearOnceAfterDownloads(): void
    {
        $video = Video::factory()->create();
        $channel = Channel::factory()->create(['name' => 'Road Clips']);
        $repository = $this->app->make(AssignmentRepository::class);

        $this->travel(1)->hour();
        $first = $repository->createAssignment($video, $channel, Batch::factory()->create());
        $this->travel(1)->hour();
        $first->update(['status' => StatusEnum::EXPIRED->value]);
        $this->travel(1)->hour();
        $second = $repository->createAssignment($video, $channel, Batch::factory()->create());
        $second->update(['expires_at' => now()->addDay()]);
        $this->travel(1)->hour();
        $repository->markDownloaded($second, '192.0.2.1', 'private-client');
        $this->travel(1)->hour();
        $this->app->make(AssignmentService::class)->returnAssignment($second);
        $this->travel(1)->hour();
        $video->delete();

        $events = $this->timeline->history($video);

        self::assertSame([
            'Verteilung beendet',
            'Video zurückgegeben',
            'Video heruntergeladen',
            'Video angeboten',
            'Angebot abgelaufen',
            'Video angeboten',
            'Video hochgeladen',
        ], array_column($events, 'event'));
        self::assertSame([null, 2, 2, 2, 1, 1, null], array_column($events, 'round'));
        self::assertSame(['14', '13', '12', '11', '10', '09', '08'], array_map(
            static fn (array $event): string => substr($event['time'], 11, 2),
            $events,
        ));
        self::assertSame([
            'time' => '2026-10-12 12:00:00',
            'event' => 'Video heruntergeladen',
            'channel' => 'Road Clips',
            'round' => 2,
        ], $events[2]);
    }

    public function testOnlyKnownFinishedStepsWithValidDatesAreShown(): void
    {
        $video = Video::factory()->create(['meta' => ['ingest' => ['steps' => [
            'validate_input_file' => ['status' => 'completed', 'finished_at' => '2026-10-12 08:00:00'],
            'lookup_and_update_video_hash' => ['status' => 'completed', 'finished_at' => '2026-02-31 13:15:00'],
            'generate_preview_for_clips' => [
                'status' => 'failed',
                'finished_at' => '2026-10-12 08:01:00',
                'error' => ['message' => 'secret'],
            ],
            'upload_video_to_dropbox' => ['status' => 'running', 'finished_at' => '2026-10-12 08:02:00'],
            'private' => ['status' => 'completed', 'finished_at' => '2026-10-12 08:03:00'],
        ]]]]);

        self::assertSame([
            'Vorschau konnte nicht erstellt werden',
            'Datei geprüft',
            'Video hochgeladen',
        ], array_column($this->timeline->history($video), 'event'));
    }

    public function testMissingRoundAndReturnDatesStayUnknownAndOnlyElapsedDeadlinesCount(): void
    {
        $video = Video::factory()->create();
        Assignment::factory()->forVideo($video)->create([
            'status' => StatusEnum::REJECTED->value,
            'offer_round' => 3,
        ]);
        Assignment::factory()->forVideo($video)->create(['expires_at' => now()->addDay()]);
        Assignment::factory()->forVideo($video)->create(['expires_at' => now()->addMinute()]);
        $this->travel(2)->minutes();

        $events = $this->timeline->history($video);

        self::assertCount(7, $events);
        self::assertSame('Angebot abgelaufen', $events[0]['event']);
        self::assertSame('2026-10-12 08:01:00', $events[0]['time']);
        self::assertSame(['Video zurückgegeben', 'Video angeboten'], array_column(array_slice($events, -2), 'event'));
        self::assertSame([null, null], array_column(array_slice($events, -2), 'time'));
        self::assertSame([3, 3], array_column(array_slice($events, -2), 'round'));
    }

    public function testOnlySharedUsagesAppearWithReferenceAndLink(): void
    {
        $video = Video::factory()->create();
        $channel = Channel::factory()->create(['name' => 'Road Clips']);
        Assignment::factory()->forVideo($video)->forChannel($channel)->create()->forceFill([
            'usage_reference' => 'Folge 401',
            'usage_video_url' => 'https://example.com/video',
            'usage_shared_at' => now(),
        ])->save();
        Assignment::factory()->forVideo($video)->create()->forceFill(['usage_reference' => 'intern'])->save();

        $used = array_values(array_filter(
            $this->timeline->history($video),
            static fn (array $event): bool => isset($event['usage']),
        ));

        self::assertCount(1, $used);
        self::assertSame('Road Clips', $used[0]['channel']);
        self::assertSame(
            ['reference' => 'Folge 401', 'videoUrl' => 'https://example.com/video'],
            $used[0]['usage'],
        );
    }
}
