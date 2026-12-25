<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Webhook;

use App\Enum\Webhook\WebhookDeliveryStatusEnum;
use App\Enum\Webhook\WebhookEventEnum;
use App\Models\Webhook;
use App\Services\Webhook\WebhookHostResolver;
use App\Services\Webhook\WebhookTestService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\DatabaseTestCase;

final class WebhookTestServiceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->resolvesTo(['93.184.216.34']);
    }

    public function testSimulatedEventIsSentAtOnceWhateverTheEndpointSubscribedTo(): void
    {
        Http::fake(['https://hooks.example.com/*' => Http::response('', 202)]);
        $webhook = $this->endpoint();

        $delivery = app(WebhookTestService::class)->send($webhook, WebhookEventEnum::DOWNLOADED);

        $this->assertSame(WebhookDeliveryStatusEnum::SUCCEEDED, $delivery->status);
        $this->assertSame(202, $delivery->response_status);
        $this->assertSame(WebhookEventEnum::DOWNLOADED->value, $delivery->event);
        Queue::assertNothingPushed();
        Http::assertSent(static function (Request $request): bool {
            $payload = json_decode($request->body(), true);

            return $payload['type'] === WebhookEventEnum::DOWNLOADED->value
                && $payload['test'] === true
                && array_keys($payload['data']) === ['video', 'channel', 'downloaded_at']
                && array_keys($payload['data']['video']) === ['id', 'original_name', 'processing_status'];
        });
    }

    public function testFailedTestIsRecordedOnceAndNotRetried(): void
    {
        Http::fake(['https://hooks.example.com/*' => Http::response('nope', 500)]);

        $delivery = app(WebhookTestService::class)->send($this->endpoint(), WebhookEventEnum::TEST);

        $this->assertSame(WebhookDeliveryStatusEnum::FAILED, $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame('Endpoint answered with HTTP 500.', $delivery->last_error);
        Queue::assertNothingPushed();
    }

    public function testEndpointInAPrivateNetworkIsReportedAsFailed(): void
    {
        $this->resolvesTo(['10.0.0.5']);
        Http::fake();

        $delivery = app(WebhookTestService::class)->send($this->endpoint(), WebhookEventEnum::TEST);

        $this->assertSame(WebhookDeliveryStatusEnum::FAILED, $delivery->status);
        $this->assertNotNull($delivery->last_error);
        Http::assertNothingSent();
    }

    public function testEveryEventHasExampleDataInTheRealShape(): void
    {
        $service = app(WebhookTestService::class);

        $this->assertSame(['message'], array_keys($service->samplePayload(WebhookEventEnum::TEST)['data']));
        $this->assertSame(['video'], array_keys($service->samplePayload(WebhookEventEnum::UPLOAD_COMPLETED)['data']));
        $this->assertSame(
            ['video', 'previous_status'],
            array_keys($service->samplePayload(WebhookEventEnum::PROCESSING_STATUS_CHANGED)['data'])
        );
        $this->assertSame(
            ['id', 'type', 'version', 'occurred_at', 'test', 'data'],
            array_keys($service->samplePayload(WebhookEventEnum::TEST))
        );
    }

    private function endpoint(): Webhook
    {
        return Webhook::factory()
            ->subscribedTo([WebhookEventEnum::UPLOAD_COMPLETED])
            ->create(['url' => 'https://hooks.example.com/in', 'is_active' => false]);
    }

    /**
     * @param list<string> $addresses
     */
    private function resolvesTo(array $addresses): void
    {
        $resolver = Mockery::mock(WebhookHostResolver::class);
        $resolver->allows('resolve')->andReturn($addresses);
        $this->app->instance(WebhookHostResolver::class, $resolver);
    }
}
