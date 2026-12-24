<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enum\Offer\OfferReturnReasonEnum;
use App\Models\Assignment;
use App\Models\OfferReturn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfferReturn>
 */
class OfferReturnFactory extends Factory
{
    protected $model = OfferReturn::class;

    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'channel_id' => fn (array $attributes): int => (int) Assignment::query()->whereKey($attributes['assignment_id'])->value('channel_id'),
            'offer_round' => 1,
            'reason' => $this->faker->randomElement(OfferReturnReasonEnum::cases()),
        ];
    }

    public function withoutReason(): static
    {
        return $this->state(['reason' => null]);
    }
}
