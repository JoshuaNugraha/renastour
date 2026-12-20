<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GalleryMediaType;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Gallery>
 */
class GalleryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(3, true));

        return [
            'category_id' => GalleryCategory::factory(),
            'media_type' => GalleryMediaType::Image,
            'title' => $title,
            'slug' => Str::slug($title),
            'location' => fake()->city().', '.fake()->country(),
            'alt' => "Foto {$title}",
            'description' => fake()->sentence(12),
            'sequence' => fake()->numberBetween(1, 50),
            'is_wide' => false,
            'is_active' => true,
        ];
    }

    public function video(): static
    {
        return $this->state([
            'media_type' => GalleryMediaType::Video,
        ]);
    }

    public function wide(): static
    {
        return $this->state([
            'is_wide' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state([
            'is_active' => false,
        ]);
    }
}
