<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\UploadSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UploadSession>
 */
class UploadSessionFactory extends Factory
{
    protected $model = UploadSession::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'original_name' => 'dashcam.mp4',
            'total_bytes' => 1000,
            'received_bytes' => 0,
            'start_sec' => 0,
            'end_sec' => 10,
            'expires_at' => now()->addDay(),
        ];
    }
}
