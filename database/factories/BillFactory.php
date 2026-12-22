<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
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
            'bill_amount' => 17800000,
            'status' => BillStatus::Pending,
            'due_date' => now()->addDay()->toDateString(),
            'payment_date' => null,
            'payment_method' => 'bca_va',
            'payment_reference' => null,
            'midtrans_order_id' => 'RNS-ORD-'.strtoupper(fake()->unique()->bothify('####????')),
            'midtrans_transaction_id' => null,
            'midtrans_transaction_status' => null,
            'midtrans_fraud_status' => null,
            'midtrans_snap_token' => 'snap-token-'.fake()->uuid(),
            'midtrans_redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/'.fake()->uuid(),
            'midtrans_payload' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state([
            'status' => BillStatus::Paid,
            'payment_date' => now(),
        ]);
    }
}
