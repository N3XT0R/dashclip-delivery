<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enum\Webhook\WebhookEventEnum;
use App\Models\Team;
use App\Models\Webhook;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Webhook>
 */
class WebhookFactory extends Factory
{
    protected $model = Webhook::class;

    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'url' => 'https://hooks.example.com/'.Str::random(8),
            'secret' => Str::random(40),
            'events' => array_keys(WebhookEventEnum::subscribableOptions()),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * @param list<WebhookEventEnum> $events
     */
    public function subscribedTo(array $events): static
    {
        return $this->state(['events' => array_map(static fn (WebhookEventEnum $event): string => $event->value, $events)]);
    }
}
