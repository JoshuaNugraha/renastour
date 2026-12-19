<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\HomeHero;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomeHero>
 */
class HomeHeroFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page_id' => Page::factory()->home(),
            'sequence' => 1,
            'kicker' => fake()->country().' • 4 Hari 3 Malam',
            'title' => fake()->sentence(5),
            'caption' => fake()->sentence(14),
            'image_alt' => fake()->sentence(4),
            'primary_button_label' => 'Lihat Paket Tour',
            'primary_button_url' => '/tours',
            'secondary_button_label' => null,
            'secondary_button_url' => null,
        ];
    }
}
