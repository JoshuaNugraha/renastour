<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\PassengerType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceDetail>
 */
class InvoiceDetailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'passenger_type' => PassengerType::Adult,
            'passenger_name' => fake()->name(),
            'passenger_info' => [
                'email' => fake()->safeEmail(),
                'phone' => '0812'.fake()->numerify('########'),
                'gender' => Gender::Male->value,
                'birth_date' => '1995-05-15',
            ],
        ];
    }
}
