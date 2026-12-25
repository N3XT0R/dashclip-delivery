<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Video;
use App\Models\VideoFingerprint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoFingerprint>
 */
class VideoFingerprintFactory extends Factory
{
    protected $model = VideoFingerprint::class;

    public function definition(): array
    {
        return [
            'video_id' => Video::factory(),
            'frames' => array_map(fn (): string => bin2hex(random_bytes(8)), range(1, 10)),
            'duration_ms' => 120,
        ];
    }
}
