<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\Webhook\WebhookDeliveryStatusEnum;
use App\Enum\Webhook\WebhookEventEnum;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Support\Collection;

class WebhookRepository
{
    /**
     * Active endpoints of a team that subscribed to the event.
     *
     * @param int $teamId the team whose endpoints are asked
     * @param WebhookEventEnum $event the event
     * @return Collection<int, Webhook>
     */
    public function subscribedEndpoints(int $teamId, WebhookEventEnum $event): Collection
    {
        return Webhook::query()
            ->where('team_id', $teamId)
            ->where('is_active', true)
            ->get()
            ->filter(static fn (Webhook $webhook): bool => $webhook->isSubscribedTo($event))
            ->values();
    }

    /**
     * @param Webhook $webhook the receiving endpoint
     * @param array{id: string, type: string, version: int, occurred_at: string, data: array<string, mixed>} $payload
     * @return WebhookDelivery
     */
    public function createDelivery(Webhook $webhook, array $payload): WebhookDelivery
    {
        return WebhookDelivery::query()->create([
            'webhook_id' => $webhook->getKey(),
            'event_id' => $payload['id'],
            'event' => $payload['type'],
            'payload' => $payload,
            'status' => WebhookDeliveryStatusEnum::PENDING,
        ]);
    }

    public function findDelivery(int $deliveryId): ?WebhookDelivery
    {
        return WebhookDelivery::query()->with('webhook')->find($deliveryId);
    }

    /**
     * Stores the outcome of one attempt.
     *
     * @param WebhookDelivery $delivery the delivery
     * @param WebhookDeliveryStatusEnum $status the resulting state
     * @param int|null $responseStatus HTTP status of the answer, if there was one
     * @param string|null $error short reason of a failure
     * @return void
     */
    public function recordAttempt(
        WebhookDelivery $delivery,
        WebhookDeliveryStatusEnum $status,
        ?int $responseStatus,
        ?string $error
    ): void {
        $delivery->forceFill([
            'status' => $status,
            'attempts' => $delivery->attempts + 1,
            'response_status' => $responseStatus,
            'last_error' => $error === null ? null : mb_substr($error, 0, 255),
            'delivered_at' => $status === WebhookDeliveryStatusEnum::SUCCEEDED ? now() : $delivery->delivered_at,
        ])->save();
    }

    public function markFailed(WebhookDelivery $delivery): void
    {
        $delivery->forceFill(['status' => WebhookDeliveryStatusEnum::FAILED])->save();
    }
}
