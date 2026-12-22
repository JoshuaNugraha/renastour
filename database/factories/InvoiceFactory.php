<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $totalAdult = 2;
        $totalChild = 0;
        $priceAdult = 8900000;
        $priceChild = 7500000;
        $totalAmount = ($totalAdult * $priceAdult) + ($totalChild * $priceChild);

        return [
            'no_form' => 'RNS-'.now()->format('Ymd').'-'.strtoupper(fake()->unique()->bothify('????##')),
            'invoice_datetime' => now(),
            'user_id' => User::factory()->customer(),
            'tour_id' => Tour::factory(),
            'tour_variant_id' => null,
            'booker_name' => fake()->name(),
            'booker_email' => fake()->safeEmail(),
            'booker_phone' => '0812'.fake()->numerify('########'),
            'total_adult' => $totalAdult,
            'total_child' => $totalChild,
            'price_adult' => $priceAdult,
            'price_child' => $priceChild,
            'status' => InvoiceStatus::Pending,
            'total_amount' => $totalAmount,
            'total_tax' => 0,
            'discount1' => 0,
            'discount2' => 0,
            'total_discount' => 0,
            'subtotal_amount' => $totalAmount,
            'outstanding_amount' => $totalAmount,
            'payment_amount' => 0,
            'return_amount' => 0,
            'due_date' => now()->addDay()->toDateString(),
            'note' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InvoiceStatus::Paid,
            'payment_amount' => $attributes['total_amount'],
            'outstanding_amount' => 0,
        ]);
    }
}
