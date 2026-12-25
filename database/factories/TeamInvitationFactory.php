<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Team;
use App\Models\TeamInvitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TeamInvitation>
 */
class TeamInvitationFactory extends Factory
{
    protected $model = TeamInvitation::class;

    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'email' => $this->faker->unique()->safeEmail(),
            'token_hash' => hash('sha256', Str::random(40)),
            'invited_by' => null,
            'expires_at' => now()->addDays(TeamInvitation::VALID_DAYS),
        ];
    }

    /** Invitation whose link is the given plain token. */
    public function withToken(string $plainToken): static
    {
        return $this->state(['token_hash' => hash('sha256', $plainToken)]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }
}
