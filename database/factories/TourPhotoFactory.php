<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Tour;
use App\Models\TourPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourPhoto>
 */
class TourPhotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tour_id' => Tour::factory(),
            'sequence' => fake()->numberBetween(1, 5),
            'alt' => fake()->sentence(4),
        ];
    }
}
