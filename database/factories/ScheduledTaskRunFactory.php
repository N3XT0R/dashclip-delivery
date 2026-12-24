<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ScheduledTaskRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduledTaskRun>
 */
class ScheduledTaskRunFactory extends Factory
{
    protected $model = ScheduledTaskRun::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task' => $this->faker->unique()->slug(2),
            'last_succeeded_at' => now(),
            'last_failed_at' => null,
            'last_exit_code' => 0,
        ];
    }
}
