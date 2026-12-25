<?php

declare(strict_types=1);

namespace App\Services\Webhook;

use App\Enum\ProcessingStatusEnum;
use App\Enum\Webhook\WebhookEventEnum;
use App\Exceptions\Webhook\WebhookException;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Repository\WebhookRepository;

/**
 * Sends a test notification right away, for connecting a receiving system: any event can be
 * simulated with example data in the real shape, and the outcome is known at once.
 */
readonly class WebhookTestService
{
    public function __construct(
        private WebhookPublisher $publisher,
        private WebhookRepository $webhooks,
        private WebhookDeliveryService $deliveries,
    ) {
    }

    /**
     * The payload a test of the given event sends, marked as test.
     *
     * @param WebhookEventEnum $event the simulated event
     * @return array<string, mixed>
     */
    public function samplePayload(WebhookEventEnum $event): array
    {
        return $this->publisher->buildPayload($event, $this->sampleData($event), isTest: true);
    }

    /**
     * Sends a test of the given event to the endpoint once, whatever it subscribed to and whether it
     * is active. A failed test is not retried.
     *
     * @param Webhook $webhook the endpoint
     * @param WebhookEventEnum $event the simulated event
     * @return WebhookDelivery the recorded attempt
     */
    public function send(Webhook $webhook, WebhookEventEnum $event): WebhookDelivery
    {
        $delivery = $this->webhooks->createDelivery($webhook, $this->samplePayload($event));

        try {
            $this->deliveries->attempt($delivery);
        } catch (WebhookException) {
            $this->deliveries->giveUp($delivery);
        }

        return $delivery->refresh();
    }

    /**
     * @return array<string, mixed> example data shaped like the real event
     */
    private function sampleData(WebhookEventEnum $event): array
    {
        $video = [
            'id' => 12345,
            'original_name' => 'example.mp4',
            'processing_status' => ProcessingStatusEnum::Completed->value,
        ];

        return match ($event) {
            WebhookEventEnum::TEST => ['message' => 'This is a test event.'],
            WebhookEventEnum::UPLOAD_COMPLETED => ['video' => $video],
            WebhookEventEnum::PROCESSING_STATUS_CHANGED => [
                'video' => $video,
                'previous_status' => ProcessingStatusEnum::Running->value,
            ],
            WebhookEventEnum::DOWNLOADED => [
                'video' => $video,
                'channel' => ['name' => 'Example channel'],
                'downloaded_at' => now()->toIso8601String(),
            ],
        };
    }
}
