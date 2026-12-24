<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\OfferWatchlistEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfferWatchlistEntry>
 */
class OfferWatchlistEntryFactory extends Factory
{
    protected $model = OfferWatchlistEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'user_id' => User::factory(),
        ];
    }

    public function forAssignment(Assignment $assignment): static
    {
        return $this->state(fn (): array => ['assignment_id' => $assignment->getKey()]);
    }
}
