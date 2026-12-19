<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Tour;
use App\Models\TourVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<TourVariant>
 */
class TourVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dayCount = fake()->numberBetween(3, 6);
        $nightCount = $dayCount - 1;
        $dateFrom = Carbon::parse(fake()->dateTimeBetween('+1 month', '+1 year'))->startOfDay();

        return [
            'tour_id' => Tour::factory(),
            'code' => 'RNS-VAR-'.strtoupper(fake()->unique()->bothify('###-####')),
            'date_from' => $dateFrom->toDateString(),
            'date_to' => $dateFrom->copy()->addDays($nightCount)->toDateString(),
            'day' => $dayCount,
            'night' => $nightCount,
            'price_adult' => fake()->numberBetween(60, 120) * 100000,
            'price_child' => fake()->numberBetween(50, 95) * 100000,
            'quota' => fake()->optional(0.75)->numberBetween(4, 20),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state([
            'is_active' => false,
        ]);
    }
}
