<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Itinerary;
use App\Models\Tour;
use App\Models\TourVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Itinerary>
 */
class ItineraryFactory extends Factory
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
            'tour_variant_id' => null,
            'day' => fake()->numberBetween(1, 5),
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
        ];
    }

    public function forVariant(TourVariant $tourVariant): static
    {
        return $this->state([
            'tour_id' => $tourVariant->tour_id,
            'tour_variant_id' => $tourVariant->id,
        ]);
    }
}
