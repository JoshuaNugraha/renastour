<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tour>
 */
class TourFactory extends Factory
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
        $tourName = fake()->unique()->city().' Discovery '.$dayCount.'H'.$nightCount.'M';

        return [
            'category_id' => TourCategory::factory(),
            'name' => $tourName,
            'slug' => Str::slug($tourName),
            'code' => 'RNS-'.strtoupper(fake()->unique()->bothify('??-###')),
            'place_from' => 'Jakarta',
            'place_to' => fake()->city().', '.fake()->country(),
            'description' => fake()->paragraph(),
            'date_from' => $dateFrom->toDateString(),
            'date_to' => $dateFrom->copy()->addDays($nightCount)->toDateString(),
            'day' => $dayCount,
            'night' => $nightCount,
            'price_adult' => fake()->numberBetween(60, 120) * 100000,
            'price_child' => fake()->numberBetween(50, 95) * 100000,
            'has_variants' => false,
        ];
    }

    public function withVariants(): static
    {
        return $this->state(static fn (): array => [
            'has_variants' => true,
        ]);
    }
}
