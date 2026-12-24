<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\WeeklyReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyReport>
 */
class WeeklyReportFactory extends Factory
{
    protected $model = WeeklyReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'week' => now()->format('o-\WW'),
            'status' => 'success',
            'report' => [],
        ];
    }
}
