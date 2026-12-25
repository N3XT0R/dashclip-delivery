<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Webhook;

use App\Enum\ProcessingStatusEnum;
use App\Enum\Webhook\WebhookDeliveryStatusEnum;
use App\Enum\Webhook\WebhookEventEnum;
use App\Jobs\SendWebhookDeliveryJob;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Download;
use App\Models\Team;
use App\Models\Video;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Services\Webhook\WebhookPublisher;
use Illuminate\Support\Facades\Queue;
use Tests\DatabaseTestCase;

final class WebhookVideoEventsTest extends DatabaseTestCase
{
    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->team = Team::factory()->create();
    }

    public function testNewVideoQueuesASignedUploadEventForTheTeamsEndpoint(): void
    {
        $webhook = Webhook::factory()->for($this->team)->create();

        $video = Video::factory()->create(['team_id' => $this->team->getKey(), 'original_name' => 'crash.mp4']);

        $delivery = WebhookDelivery::query()->sole();
        $this->assertTrue($delivery->webhook->is($webhook));
        $this->assertSame(WebhookEventEnum::UPLOAD_COMPLETED->value, $delivery->event);
        $this->assertSame(WebhookDeliveryStatusEnum::PENDING, $delivery->status);
        $this->assertSame($delivery->event_id, $delivery->payload['id']);
        $this->assertSame(1, $delivery->payload['version']);
        $this->assertSame(['id' => $video->getKey(), 'original_name' => 'crash.mp4'], array_intersect_key(
            $delivery->payload['data']['video'],
            ['id' => true, 'original_name' => true]
        ));
        Queue::assertPushed(SendWebhookDeliveryJob::class, fn (SendWebhookDeliveryJob $job): bool => $job->deliveryId === $delivery->getKey());
    }

    public function testEndpointsOfOtherTeamsInactiveOrUnsubscribedOnesGetNothing(): void
    {
        Webhook::factory()->create();
        Webhook::factory()->for($this->team)->inactive()->create();
        Webhook::factory()->for($this->team)->subscribedTo([WebhookEventEnum::DOWNLOADED])->create();

        Video::factory()->create(['team_id' => $this->team->getKey()]);
        Video::factory()->create(['team_id' => null]);

        $this->assertSame(0, WebhookDelivery::query()->count());
        Queue::assertNothingPushed();
    }

    public function testProcessingStatusChangeCarriesTheNewAndThePreviousStatus(): void
    {
        $video = Video::factory()->create(['team_id' => $this->team->getKey(), 'processing_status' => ProcessingStatusEnum::Pending]);
        Webhook::factory()->for($this->team)->subscribedTo([WebhookEventEnum::PROCESSING_STATUS_CHANGED])->create();

        $video->update(['original_name' => 'renamed.mp4']);
        $video->update(['processing_status' => ProcessingStatusEnum::Completed]);

        $delivery = WebhookDelivery::query()->sole();
        $this->assertSame(WebhookEventEnum::PROCESSING_STATUS_CHANGED->value, $delivery->event);
        $this->assertSame('completed', $delivery->payload['data']['video']['processing_status']);
        $this->assertSame('pending', $delivery->payload['data']['previous_status']);
    }

    public function testDownloadByAChannelNamesTheChannel(): void
    {
        $video = Video::factory()->create(['team_id' => $this->team->getKey()]);
        Webhook::factory()->for($this->team)->subscribedTo([WebhookEventEnum::DOWNLOADED])->create();
        $assignment = Assignment::factory()
            ->for($video)
            ->for(Channel::factory()->create(['name' => 'Road Watch']))
            ->create();

        Download::factory()->forAssignment($assignment)->create();

        $delivery = WebhookDelivery::query()->sole();
        $this->assertSame(WebhookEventEnum::DOWNLOADED->value, $delivery->event);
        $this->assertSame('Road Watch', $delivery->payload['data']['channel']['name']);
        $this->assertSame($video->getKey(), $delivery->payload['data']['video']['id']);
        $this->assertNotNull($delivery->payload['data']['downloaded_at']);
    }

    public function testTestEventGoesToTheEndpointWhateverItSubscribedTo(): void
    {
        $webhook = Webhook::factory()->for($this->team)->subscribedTo([WebhookEventEnum::DOWNLOADED])->create();

        app(WebhookPublisher::class)->sendTest($webhook);

        $this->assertSame(WebhookEventEnum::TEST->value, WebhookDelivery::query()->sole()->event);
    }
}
