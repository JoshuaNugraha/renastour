<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'address' => fake()->address(),
            'whatsapp' => '+62 812-'.fake()->numerify('####-####'),
            'phone' => '+62 21-'.fake()->numerify('####-####'),
            'maps' => 'https://maps.google.com/?q='.rawurlencode(fake()->city()),
            'about_us' => fake()->sentence(16),
            'email' => fake()->unique()->companyEmail(),
        ];
    }
}
