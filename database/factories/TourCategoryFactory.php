<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TourCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TourCategory>
 */
class TourCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categoryName = fake()->unique()->country();

        return [
            'name' => $categoryName,
            'slug' => Str::slug($categoryName),
        ];
    }
}
