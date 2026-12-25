<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\OfferTeamNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfferTeamNote>
 */
class OfferTeamNoteFactory extends Factory
{
    protected $model = OfferTeamNote::class;

    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'channel_id' => fn (array $attributes): int => (int) Assignment::query()->whereKey($attributes['assignment_id'])->value('channel_id'),
            'user_id' => User::factory(),
            'body' => $this->faker->sentence(),
            'rating' => $this->faker->numberBetween(OfferTeamNote::MIN_RATING, OfferTeamNote::MAX_RATING),
        ];
    }
}
