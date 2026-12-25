<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\Webhook\WebhookTargetNotAllowedException;
use App\Repository\WebhookRepository;
use App\Services\Webhook\WebhookDeliveryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Sends one webhook delivery; failed attempts are retried a limited number of times with growing
 * pauses, then the delivery is marked failed.
 */
class SendWebhookDeliveryJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $deliveryId)
    {
    }

    /**
     * Seconds to wait before the second, third, fourth and fifth attempt.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(WebhookRepository $webhooks, WebhookDeliveryService $deliveries): void
    {
        $delivery = $webhooks->findDelivery($this->deliveryId);
        if ($delivery === null || $delivery->webhook === null) {
            return;
        }

        try {
            $deliveries->attempt($delivery);
        } catch (WebhookTargetNotAllowedException $exception) {
            // retrying cannot make a private address public
            $this->fail($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $webhooks = app(WebhookRepository::class);
        $delivery = $webhooks->findDelivery($this->deliveryId);
        if ($delivery !== null) {
            app(WebhookDeliveryService::class)->giveUp($delivery);
        }
    }
}
