<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enum\Video\VideoSimilarityStatusEnum;
use App\Models\Video;
use App\Models\VideoSimilarityMatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoSimilarityMatch>
 */
class VideoSimilarityMatchFactory extends Factory
{
    protected $model = VideoSimilarityMatch::class;

    public function definition(): array
    {
        return [
            'video_id' => Video::factory(),
            'similar_video_id' => Video::factory(),
            'score' => 0.9,
            'status' => VideoSimilarityStatusEnum::OPEN,
        ];
    }
}
