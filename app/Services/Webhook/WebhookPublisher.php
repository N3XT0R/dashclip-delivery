<?php

declare(strict_types=1);

namespace App\Services\Webhook;

use App\Enum\Webhook\WebhookEventEnum;
use App\Jobs\SendWebhookDeliveryJob;
use App\Models\Webhook;
use App\Repository\WebhookRepository;
use Illuminate\Support\Str;

/**
 * Turns an event of a team into one queued delivery per subscribed endpoint.
 */
readonly class WebhookPublisher
{
    public const int PAYLOAD_VERSION = 1;

    public function __construct(private WebhookRepository $webhooks)
    {
    }

    /**
     * @param int|null $teamId the team the event belongs to; nothing is sent without one
     * @param WebhookEventEnum $event the event
     * @param array<string, mixed> $data event data, the `data` member of the payload
     * @return int number of queued deliveries
     */
    public function publish(?int $teamId, WebhookEventEnum $event, array $data): int
    {
        if ($teamId === null) {
            return 0;
        }

        $endpoints = $this->webhooks->subscribedEndpoints($teamId, $event);
        foreach ($endpoints as $webhook) {
            $this->queue($webhook, $event, $data);
        }

        return $endpoints->count();
    }

    /**
     * Sends a test event to one endpoint, whatever it subscribed to.
     *
     * @param Webhook $webhook the endpoint
     * @return void
     */
    public function sendTest(Webhook $webhook): void
    {
        $this->queue($webhook, WebhookEventEnum::TEST, ['message' => 'This is a test event.']);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function queue(Webhook $webhook, WebhookEventEnum $event, array $data): void
    {
        $delivery = $this->webhooks->createDelivery($webhook, [
            'id' => (string) Str::uuid(),
            'type' => $event->value,
            'version' => self::PAYLOAD_VERSION,
            'occurred_at' => now()->toIso8601String(),
            'data' => $data,
        ]);

        SendWebhookDeliveryJob::dispatch((int) $delivery->getKey())->afterCommit();
    }
}
