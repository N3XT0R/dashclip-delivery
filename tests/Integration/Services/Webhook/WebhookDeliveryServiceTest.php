<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Webhook;

use App\Enum\Webhook\WebhookDeliveryStatusEnum;
use App\Exceptions\Webhook\WebhookDeliveryFailedException;
use App\Exceptions\Webhook\WebhookTargetNotAllowedException;
use App\Jobs\SendWebhookDeliveryJob;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Repository\WebhookRepository;
use App\Services\Webhook\WebhookDeliveryService;
use App\Services\Webhook\WebhookHostResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery;
use RuntimeException;
use Tests\DatabaseTestCase;

final class WebhookDeliveryServiceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->resolvesTo(['93.184.216.34']);
        $this->travelTo('2026-12-25 12:00:00');
    }

    public function testSuccessfulDeliveryIsSignedAndRecorded(): void
    {
        Http::fake(['https://hooks.example.com/*' => Http::response('', 204)]);
        $delivery = $this->delivery();

        app(WebhookDeliveryService::class)->attempt($delivery);

        $delivery->refresh();
        $this->assertSame(WebhookDeliveryStatusEnum::SUCCEEDED, $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame(204, $delivery->response_status);
        $this->assertNotNull($delivery->delivered_at);
        Http::assertSent(function (Request $request) use ($delivery): bool {
            $timestamp = now()->getTimestamp();
            $expected = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$request->body(), 'top-secret');

            return $request->url() === 'https://hooks.example.com/in'
                && $request->header('X-Dashclip-Signature')[0] === $expected
                && $request->header('X-Dashclip-Delivery')[0] === $delivery->event_id
                && json_decode($request->body(), true) === $delivery->payload;
        });
    }

    public function testErrorAnswerKeepsTheDeliveryPendingForARetry(): void
    {
        Http::fake(['https://hooks.example.com/*' => Http::response('nope', 500)]);
        $delivery = $this->delivery();

        try {
            app(WebhookDeliveryService::class)->attempt($delivery);
            $this->fail('A failed attempt must be reported.');
        } catch (WebhookDeliveryFailedException) {
        }

        $delivery->refresh();
        $this->assertSame(WebhookDeliveryStatusEnum::PENDING, $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame(500, $delivery->response_status);
        $this->assertSame('Endpoint answered with HTTP 500.', $delivery->last_error);
    }

    public function testConnectionErrorIsRecordedForARetry(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));
        $delivery = $this->delivery();

        $this->expectException(WebhookDeliveryFailedException::class);

        try {
            app(WebhookDeliveryService::class)->attempt($delivery);
        } finally {
            $this->assertSame('Connection failed: timed out', $delivery->refresh()->last_error);
            $this->assertNull($delivery->response_status);
        }
    }

    public function testPrivateTargetIsNeverCalled(): void
    {
        Http::fake();
        $this->resolvesTo(['10.0.0.8']);
        $delivery = $this->delivery();

        try {
            app(WebhookDeliveryService::class)->attempt($delivery);
            $this->fail('A private target must be refused.');
        } catch (WebhookTargetNotAllowedException) {
        }

        Http::assertNothingSent();
        $this->assertSame(WebhookDeliveryStatusEnum::FAILED, $delivery->refresh()->status);
    }

    public function testJobRetriesWithGrowingPausesAndGivesUpAfterTheLastAttempt(): void
    {
        $delivery = $this->delivery();
        $job = new SendWebhookDeliveryJob((int) $delivery->getKey());

        $this->assertSame(5, $job->tries);
        $this->assertSame([60, 300, 900, 3600], $job->backoff());

        $job->failed(new RuntimeException('last attempt failed'));

        $this->assertSame(WebhookDeliveryStatusEnum::FAILED, $delivery->refresh()->status);
    }

    public function testJobSendsTheDelivery(): void
    {
        Http::fake(['https://hooks.example.com/*' => Http::response('', 200)]);
        $delivery = $this->delivery();

        SendWebhookDeliveryJob::dispatchSync((int) $delivery->getKey());

        $this->assertSame(WebhookDeliveryStatusEnum::SUCCEEDED, $delivery->refresh()->status);
    }

    public function testJobFailsAtOnceForAPrivateTarget(): void
    {
        Http::fake();
        $this->resolvesTo(['127.0.0.1']);
        $delivery = $this->delivery();
        $job = Mockery::mock(SendWebhookDeliveryJob::class, [(int) $delivery->getKey()])->makePartial();
        $job->shouldReceive('fail')->once();

        $job->handle(app(WebhookRepository::class), app(WebhookDeliveryService::class));

        Http::assertNothingSent();
    }

    public function testJobIgnoresDeliveriesThatNoLongerExist(): void
    {
        Http::fake();
        $job = new SendWebhookDeliveryJob(999999);

        $job->handle(app(WebhookRepository::class), app(WebhookDeliveryService::class));
        $job->failed(null);

        Http::assertNothingSent();
        $this->assertSame(0, WebhookDelivery::query()->count());
    }

    private function delivery(): WebhookDelivery
    {
        $webhook = Webhook::factory()->create(['url' => 'https://hooks.example.com/in', 'secret' => 'top-secret']);

        return WebhookDelivery::factory()->for($webhook)->create();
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
