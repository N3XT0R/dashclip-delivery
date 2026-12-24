<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Constants\Config\DefaultConfigEntry;
use App\Enum\Offer\OfferReturnReasonEnum;
use App\Enum\StatusEnum;
use App\Facades\Cfg;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Download;
use App\Models\Video;
use App\DTO\ChannelPoolDto;
use App\Repository\ClipRepository;
use App\Services\AssignmentService;
use App\ValueObjects\AssignmentRun;
use App\ValueObjects\VideoAssignmentContext;
use Illuminate\Http\Request;
use Mockery;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\DatabaseTestCase;

class AssignmentServiceTest extends DatabaseTestCase
{
    protected AssignmentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Register a fake route so URL::temporarySignedRoute() can generate a URL.
        Route::get('/assignments/{assignment}/download', fn () => 'ok')
            ->name('assignments.download');
        $this->service = $this->app->make(AssignmentService::class);
    }

    public function testFetchPendingReturnsReadyAssignmentsForChannelOrderedById(): void
    {
        $batch = Batch::factory()->type('assign')->finished()->create();
        $channel = Channel::factory()->create();

        // Two videos for the same channel (unique constraint requires distinct videos per (channel, video))
        $v1 = Video::factory()->create();
        $v2 = Video::factory()->create();

        // Ready statuses should be returned
        $a1 = Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for($v1, 'video')
            ->create(['status' => StatusEnum::NOTIFIED->value]);
        $a2 = Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for($v2, 'video')
            ->create(['status' => StatusEnum::QUEUED->value]);

        // Different channel -> excluded
        Assignment::factory()->for($batch, 'batch')->for(Channel::factory(), 'channel')->for(Video::factory(), 'video')
            ->create(['status' => StatusEnum::NOTIFIED->value]);

        // Not ready status -> excluded
        Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for(Video::factory(), 'video')
            ->create(['status' => StatusEnum::PICKEDUP->value]);

        $items = $this->service->fetchPending($batch, $channel);

        // Ordered by id ASC: a1 then a2
        $this->assertCount(2, $items);
        $this->assertSame([$a1->id, $a2->id], $items->pluck('id')->all());
        $this->assertTrue($items[0]->relationLoaded('video'));
        $this->assertTrue($items[0]->video->relationLoaded('clips'));
    }

    public function testFetchForZipFiltersByIdsAndReadyStatuses(): void
    {
        $batch = Batch::factory()->type('assign')->finished()->create();
        $channel = Channel::factory()->create();

        $v1 = Video::factory()->create();
        $v2 = Video::factory()->create();
        $v3 = Video::factory()->create();

        $a1 = Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for($v1, 'video')
            ->create(['status' => StatusEnum::QUEUED->value]);
        $a2 = Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for($v2, 'video')
            ->create(['status' => StatusEnum::NOTIFIED->value]);
        // Not ready -> should be filtered out even if id included
        $a3 = Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for($v3, 'video')
            ->create(['status' => StatusEnum::PICKEDUP->value]);

        // Include all three ids; only a1 and a2 should be returned
        $ids = collect([$a1->id, $a2->id, $a3->id]);
        $items = $this->service->fetchForZip($batch, $channel, $ids);

        $this->assertEqualsCanonicalizing([$a1->id, $a2->id], $items->pluck('id')->all());
        $this->assertTrue($items[0]->relationLoaded('video'));
        $this->assertTrue($items[0]->video->relationLoaded('clips'));
    }

    public function testFetchPickedUpReturnsOnlyPickedUpForBatchAndChannel(): void
    {
        $batch = Batch::factory()->type('assign')->finished()->create();
        $channel = Channel::factory()->create();

        $vp = Video::factory()->create();
        $vq = Video::factory()->create();

        $picked = Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for($vp, 'video')
            ->create(['status' => StatusEnum::PICKEDUP->value]);

        Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for($vq, 'video')
            ->create(['status' => StatusEnum::NOTIFIED->value]);

        Assignment::factory()->for($batch, 'batch')->for(Channel::factory(), 'channel')->for(Video::factory(), 'video')
            ->create(['status' => StatusEnum::PICKEDUP->value]);

        $items = app(AssignmentService::class)->fetchPickedUp($batch, $channel);

        $this->assertCount(1, $items);
        $this->assertTrue($items->first()->is($picked));
    }

    public function testMarkUnusedResetsPickedUpBackToQueuedAndClearsFields(): void
    {
        $batch = Batch::factory()->type('assign')->finished()->create();
        $channel = Channel::factory()->create();

        $v1 = Video::factory()->create();
        $v2 = Video::factory()->create();

        $picked1 = Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for($v1, 'video')
            ->create([
                'status' => StatusEnum::PICKEDUP->value,
                'download_token' => 'tok',
                'expires_at' => now()->addDay(),
                'last_notified_at' => now()->subHour(),
            ]);

        // Not picked up -> should not be touched
        $notPicked = Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for($v2, 'video')
            ->create([
                'status' => StatusEnum::NOTIFIED->value,
                'download_token' => 'tok2',
                'expires_at' => now()->addDay(),
                'last_notified_at' => now()->subHour(),
            ]);

        $updated = $this->service->markUnused($batch, $channel, collect([$picked1->id, $notPicked->id]));

        $this->assertTrue($updated);

        $this->assertSame(StatusEnum::REJECTED->value, $picked1->fresh()->status);
        $this->assertNull($picked1->fresh()->download_token);
        $this->assertNull($picked1->fresh()->expires_at);
        $this->assertNull($picked1->fresh()->last_notified_at);

        // untouched
        $this->assertSame(StatusEnum::NOTIFIED->value, $notPicked->fresh()->status);
        $this->assertSame('tok2', $notPicked->fresh()->download_token);
    }

    public function testMarkUnusedReturnsFalseWhenNothingMatches(): void
    {
        $batch = Batch::factory()->type('assign')->finished()->create();
        $channel = Channel::factory()->create();

        $a = Assignment::factory()->for($batch, 'batch')->for($channel, 'channel')->for(Video::factory(), 'video')
            ->create(['status' => StatusEnum::NOTIFIED->value]);

        $this->assertFalse($this->service->markUnused($batch, $channel, collect([$a->id])));
    }

    public function testMarkDownloadedSetsPickedUpAndCreatesDownloadRow(): void
    {
        $assignment = Assignment::factory()
            ->for(Batch::factory()->type('assign')->finished(), 'batch')
            ->for(Channel::factory(), 'channel')
            ->for(Video::factory(), 'video')
            ->create(['status' => StatusEnum::NOTIFIED->value]);

        $this->service->markDownloaded($assignment, '203.0.113.10', 'UA/1.0');

        $fresh = $assignment->fresh();
        $this->assertSame(StatusEnum::PICKEDUP->value, $fresh->status);

        $this->assertDatabaseHas('downloads', [
            'assignment_id' => $assignment->id,
            'ip' => '203.0.113.10',
            'user_agent' => 'UA/1.0',
        ]);
        $this->assertNotNull(Download::query()->where('assignment_id', $assignment->id)->value('bytes_sent'));
    }

    public function testPrepareDownloadSetsTokenStatusAndReturnsSignedUrlWithTParam(): void
    {
        // Freeze time so expiry calculations are deterministic
        Carbon::setTestNow('2025-08-12 09:00:00');

        // Create a queued assignment without expiry or token
        $assignment = Assignment::factory()
            ->for(Batch::factory()->type('assign')->finished(), 'batch')
            ->for(Channel::factory(), 'channel')
            ->for(Video::factory(), 'video')
            ->create([
                'status' => StatusEnum::QUEUED->value,
                'expires_at' => null,
                'download_token' => null,
            ]);

        $ttlDays = Cfg::get(DefaultConfigEntry::EXPIRE_AFTER_DAYS, 'default', 6);

        // Act: prepare for download with TTL = 24 hours
        $url = $this->service->prepareDownload($assignment, $ttlDays);

        // Parse the signed URL into path + query components
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $qs);

        // The assignment id is embedded in the PATH, not in the query string
        $this->assertSame("/d/{$assignment->id}", $parts['path'] ?? '');

        // Required signed-route params should be present
        $this->assertArrayHasKey('signature', $qs);
        $this->assertArrayHasKey('expires', $qs);
        $this->assertArrayHasKey('t', $qs);

        // The stored download_token must equal sha256 of the plain token 't'
        $this->assertSame(hash('sha256', $qs['t']), $assignment->fresh()->download_token);

        // Status transition: QUEUED -> NOTIFIED; last_notified_at must be set
        $this->assertSame(StatusEnum::NOTIFIED->value, $assignment->fresh()->status);
        $this->assertNotNull($assignment->fresh()->last_notified_at);

        // Expiry must be exactly now + Cfg value
        $this->assertTrue($assignment->fresh()->expires_at->isSameSecond(now()->addDays($ttlDays)->endOfDay()));

        // verify the signature is valid for the generated URL
        $this->assertTrue(
            URL::hasValidSignature(
                Request::create($url)
            )
        );
    }


    public function testPrepareDownloadHonorsExistingSoonerExpiry(): void
    {
        Carbon::setTestNow('2025-08-12 09:00:00');

        // expires_at sooner than ttlHours -> should keep the earlier expiry
        $existingExpiry = now()->addHours(6);

        $assignment = Assignment::factory()
            ->for(Batch::factory()->type('assign')->finished(), 'batch')
            ->for(Channel::factory(), 'channel')
            ->for(Video::factory(), 'video')
            ->create([
                'status' => StatusEnum::NOTIFIED->value, // already notified; status should stay
                'expires_at' => $existingExpiry,
            ]);

        $url = $this->service->prepareDownload($assignment);

        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $qs);
        $this->assertArrayHasKey('t', $qs);

        // Status remains NOTIFIED (was not QUEUED)
        $this->assertSame(StatusEnum::NOTIFIED->value, $assignment->fresh()->status);

        // Expires_at stays the earlier one
        $this->assertTrue($assignment->fresh()->expires_at->equalTo($existingExpiry));
        $this->assertSame(hash('sha256', $qs['t']), $assignment->fresh()->download_token);
    }

    public function testExpandBundlesReturnsPoolUnchangedWhenNoBundlesArePresent(): void
    {
        $v1 = Video::factory()->create();
        $v2 = Video::factory()->create();
        $pool = collect([$v1, $v2]);

        $result = $this->service->expandBundles($pool);

        $this->assertCount(2, $result);
        $this->assertSame(
            [$v1->getKey(), $v2->getKey()],
            $result->pluck('id')->sort()->values()->all()
        );
    }


    public function testExpandBundlesAddsAllVideosBelongingToABundle(): void
    {
        $v1 = Video::factory()->create();
        $v2 = Video::factory()->create();
        $v3 = Video::factory()->create(); // not in bundle

        // bundle "B-A" includes v1 + v2
        Clip::factory()->forVideo($v1)->create(['bundle_key' => 'B-A']);
        Clip::factory()->forVideo($v2)->create(['bundle_key' => 'B-A']);

        $pool = collect([$v1]);

        $result = $this->service->expandBundles($pool);

        $this->assertCount(2, $result);
        $this->assertTrue($result->pluck('id')->contains($v1->getKey()));
        $this->assertTrue($result->pluck('id')->contains($v2->getKey()));
    }

    public function testExpandBundlesExpandsMultipleBundleGroups(): void
    {
        $v1 = Video::factory()->create();
        $v2 = Video::factory()->create();
        $v3 = Video::factory()->create();
        $v4 = Video::factory()->create();

        // bundle-1: v1 + v2
        Clip::factory()->forVideo($v1)->create(['bundle_key' => 'X']);
        Clip::factory()->forVideo($v2)->create(['bundle_key' => 'X']);

        // bundle-2: v3 + v4
        Clip::factory()->forVideo($v3)->create(['bundle_key' => 'Y']);
        Clip::factory()->forVideo($v4)->create(['bundle_key' => 'Y']);

        $pool = collect([$v1, $v3]);

        $result = $this->service->expandBundles($pool);

        $this->assertCount(4, $result);
        $this->assertSame(
            [$v1->id, $v2->id, $v3->id, $v4->id],
            $result->pluck('id')->sort()->values()->all()
        );
    }

    public function testExpandBundlesKeepsPoolWhenBundleHasNoAdditionalVideos(): void
    {
        $v1 = Video::factory()->create();

        // bundle only contains v1
        Clip::factory()->forVideo($v1)->create(['bundle_key' => 'ONLY']);

        $pool = collect([$v1]);

        $result = $this->service->expandBundles($pool);

        $this->assertCount(1, $result);
        $this->assertSame($v1->getKey(), $result->first()->getKey());
    }

    public function testExpandBundlesKeepsPoolWhenTheBundleKeysResolveToNoVideos(): void
    {
        $video = Video::factory()->create();
        $clips = Mockery::mock(ClipRepository::class);
        $clips->shouldReceive('getBundleKeysForVideos')->andReturn(collect(['GONE']));
        $clips->shouldReceive('getVideoIdsForBundleKeys')->andReturn(collect());
        $this->app->instance(ClipRepository::class, $clips);

        $result = $this->service->expandBundles(collect([$video]));

        $this->assertSame([$video->getKey()], $result->pluck('id')->all());
    }

    public function testExpandBundlesDoesNotDuplicateVideosWhenBundleAlreadyFullyPresent(): void
    {
        $v1 = Video::factory()->create();
        $v2 = Video::factory()->create();

        Clip::factory()->forVideo($v1)->create(['bundle_key' => 'B']);
        Clip::factory()->forVideo($v2)->create(['bundle_key' => 'B']);

        $pool = collect([$v2, $v1]); // intentionally reversed

        $result = $this->service->expandBundles($pool);

        $this->assertCount(2, $result);
        $this->assertSame(
            [$v1->id, $v2->id],
            $result->pluck('id')->sort()->values()->all()
        );
    }

    public function testCanReturnAssignmentReturnsFalseForNull(): void
    {
        $this->assertFalse($this->service->canReturnAssignment(null));
    }

    public function testCanReturnAssignmentReturnsFalseWhenExpired(): void
    {
        $assignment = Assignment::factory()
            ->for(Batch::factory()->type('assign')->finished(), 'batch')
            ->for(Channel::factory(), 'channel')
            ->for(Video::factory(), 'video')
            ->create([
                'status' => StatusEnum::NOTIFIED->value,
                'expires_at' => now()->subMinute(),
            ]);

        $this->assertFalse($this->service->canReturnAssignment($assignment));
    }

    public function testCanReturnAssignmentReturnsFalseForNonReturnableStatus(): void
    {
        $assignment = Assignment::factory()
            ->for(Batch::factory()->type('assign')->finished(), 'batch')
            ->for(Channel::factory(), 'channel')
            ->for(Video::factory(), 'video')
            ->create([
                'status' => StatusEnum::EXPIRED->value,
                'expires_at' => now()->addHour(),
            ]);

        $this->assertFalse($this->service->canReturnAssignment($assignment));
    }

    public function testCanReturnAssignmentReturnsTrueForAllReturnableStatuses(): void
    {
        foreach (StatusEnum::getReturnableStatuses() as $status) {
            $assignment = Assignment::factory()
                ->for(Batch::factory()->type('assign')->finished(), 'batch')
                ->for(Channel::factory(), 'channel')
                ->for(Video::factory(), 'video')
                ->create([
                    'status' => $status,
                    'expires_at' => now()->addHour(),
                ]);

            $this->assertTrue(
                $this->service->canReturnAssignment($assignment),
                "Status {$status} should be returnable"
            );
        }
    }

    public function testCanReturnAssignmentReturnsTrueWhenExpiresAtIsNullAndStatusIsReturnable(): void
    {
        $assignment = Assignment::factory()
            ->for(Batch::factory()->type('assign')->finished(), 'batch')
            ->for(Channel::factory(), 'channel')
            ->for(Video::factory(), 'video')
            ->create([
                'status' => StatusEnum::NOTIFIED->value,
                'expires_at' => null,
            ]);

        $this->assertTrue($this->service->canReturnAssignment($assignment));
    }

    public function testReturnAssignmentSetsStatusRejectedAndReturnsTrue(): void
    {
        $assignment = Assignment::factory()
            ->for(Batch::factory()->type('assign')->finished(), 'batch')
            ->for(Channel::factory(), 'channel')
            ->for(Video::factory(), 'video')
            ->create([
                'status' => StatusEnum::NOTIFIED->value,
                'expires_at' => now()->addHour(),
            ]);

        $result = $this->service->returnAssignment($assignment);

        $this->assertTrue($result);
        $this->assertSame(StatusEnum::REJECTED->value, $assignment->fresh()->status);
    }

    public function testAnOfferThatCannotBeReturnedRecordsNoReturn(): void
    {
        $offer = Assignment::factory()->create(['status' => StatusEnum::EXPIRED->value]);

        $this->assertFalse($this->service->returnAssignment($offer, null, OfferReturnReasonEnum::OTHER));
        $this->assertDatabaseCount('offer_returns', 0);
    }

    public function testReturnAssignmentLogsActivityWhenUserIsProvided(): void
    {
        $user = \App\Models\User::factory()->create();

        $assignment = Assignment::factory()
            ->for(Batch::factory()->type('assign')->finished(), 'batch')
            ->for(Channel::factory(), 'channel')
            ->for(Video::factory(), 'video')
            ->create([
                'status' => StatusEnum::NOTIFIED->value,
                'expires_at' => now()->addHour(),
            ]);

        $result = $this->service->returnAssignment($assignment, $user);

        $this->assertTrue($result);

        $this->assertDatabaseHas('activity_log', [
            'subject_id' => $assignment->getKey(),
            'subject_type' => Assignment::class,
            'causer_id' => $user->getKey(),
            'description' => 'Assignment rejected by channel',
        ]);
    }

    public function testReturnAssignmentOnAnOfferOfADeletedVideoDoesNotThrow(): void
    {
        $video = Video::factory()->create();
        $assignment = Assignment::factory()
            ->for(Batch::factory()->type('assign')->finished(), 'batch')
            ->for(Channel::factory(), 'channel')
            ->for($video, 'video')
            ->create([
                'status' => StatusEnum::PICKEDUP->value,
                'expires_at' => now()->addHour(),
            ]);
        $video->delete();

        $result = $this->service->returnAssignment($assignment, \App\Models\User::factory()->create());

        $this->assertTrue($result);
        $this->assertSame(StatusEnum::REJECTED->value, $assignment->fresh()->status);
    }

    public function testAssignGroupToChannelFlagsViaPreferredChannel(): void
    {
        $channel = Channel::factory()->create();
        $video = Video::factory()->create();
        $batch = Batch::factory()->create();

        $run = new AssignmentRun(
            groups: collect([collect([$video])]),
            channelPool: new ChannelPoolDto(
                channels: collect([$channel]),
                rotationPool: collect([$channel]),
                quota: [$channel->getKey() => 5],
            ),
            videoContext: new VideoAssignmentContext(
                blockedByVideo: [],
                assignedChannelsByVideo: [],
                preferredChannelIdByVideo: [$video->getKey() => $channel->getKey()],
            ),
            batch: $batch,
        );

        $count = $this->service->assignGroupToChannel(collect([$video]), $channel, $run, viaPreferred: true);

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('assignments', [
            'video_id' => $video->getKey(),
            'channel_id' => $channel->getKey(),
            'via_preferred_channel' => true,
        ]);
    }

    public function testAssignGroupToChannelSkipsAVideoDeletedSinceTheRunLoadedIt(): void
    {
        $channel = Channel::factory()->create();
        $kept = Video::factory()->create();
        $deleted = Video::factory()->create();
        $batch = Batch::factory()->create();
        $run = new AssignmentRun(
            groups: collect([collect([$kept, $deleted])]),
            channelPool: new ChannelPoolDto(
                channels: collect([$channel]),
                rotationPool: collect([$channel]),
                quota: [$channel->getKey() => 5],
            ),
            videoContext: new VideoAssignmentContext(
                blockedByVideo: [],
                assignedChannelsByVideo: [],
                preferredChannelIdByVideo: [],
            ),
            batch: $batch,
        );
        Video::query()->whereKey($deleted->getKey())->first()->delete();

        $count = $this->service->assignGroupToChannel(collect([$kept, $deleted]), $channel, $run);

        $this->assertSame(1, $count);
        $this->assertSame(4, $run->channelPool->quota[$channel->getKey()]);
        $this->assertDatabaseHas('assignments', ['video_id' => $kept->getKey(), 'channel_id' => $channel->getKey()]);
        $this->assertDatabaseMissing('assignments', ['video_id' => $deleted->getKey()]);
    }
}
