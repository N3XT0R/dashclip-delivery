<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enum\Announcement\AudienceEnum;
use App\Enum\Announcement\LevelEnum;
use App\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    public function definition(): array
    {
        return [
            'text_de' => 'Hinweis ' . $this->faker->unique()->uuid(),
            'text_en' => 'Notice ' . $this->faker->unique()->uuid(),
            'level' => LevelEnum::INFO,
            'audience' => AudienceEnum::ALL,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
        ];
    }

    public function forAudience(AudienceEnum $audience): static
    {
        return $this->state(['audience' => $audience]);
    }
}
