<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GalleryCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GalleryCategory>
 */
class GalleryCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categoryName = fake()->unique()->words(2, true);
        $formattedName = Str::title($categoryName);

        return [
            'name' => $formattedName,
            'slug' => Str::slug($formattedName),
            'description' => fake()->sentence(12),
            'image_alt' => "Gallery {$formattedName} Renas Tour",
            'sequence' => fake()->numberBetween(1, 20),
        ];
    }
}
