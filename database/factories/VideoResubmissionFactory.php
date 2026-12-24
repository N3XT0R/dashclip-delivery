<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Video;
use App\Models\VideoResubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoResubmission>
 */
class VideoResubmissionFactory extends Factory
{
    protected $model = VideoResubmission::class;

    public function definition(): array
    {
        return [
            'video_id' => Video::factory(),
            'user_id' => null,
            'finished_at' => now()->subWeeks(5),
            'offered_at' => null,
        ];
    }

    public function offered(): static
    {
        return $this->state(['offered_at' => now()]);
    }
}
