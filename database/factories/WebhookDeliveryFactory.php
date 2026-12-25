<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enum\Webhook\WebhookDeliveryStatusEnum;
use App\Enum\Webhook\WebhookEventEnum;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebhookDelivery>
 */
class WebhookDeliveryFactory extends Factory
{
    protected $model = WebhookDelivery::class;

    public function definition(): array
    {
        $eventId = (string) Str::uuid();

        return [
            'webhook_id' => Webhook::factory(),
            'event_id' => $eventId,
            'event' => WebhookEventEnum::TEST->value,
            'payload' => ['id' => $eventId, 'type' => WebhookEventEnum::TEST->value, 'version' => 1, 'data' => []],
            'status' => WebhookDeliveryStatusEnum::PENDING,
            'attempts' => 0,
        ];
    }
}
