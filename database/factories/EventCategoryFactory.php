<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EventCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventCategory>
 */
class EventCategoryFactory extends Factory
{
    protected $model = EventCategory::class;

    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(1000, 999999);

        return [
            'slug' => 'category-' . $number,
            'name_de' => 'Kategorie ' . $number,
            'name_en' => 'Category ' . $number,
            'sort_order' => 100,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
