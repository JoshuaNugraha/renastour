<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BillStatus;
use App\Enums\MidtransFraudStatus;
use App\Enums\MidtransTransactionStatus;
use App\Models\Concerns\HasAuditUsers;
use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invoice_id',
    'bill_amount',
    'status',
    'due_date',
    'payment_date',
    'payment_method',
    'payment_reference',
    'midtrans_order_id',
    'midtrans_transaction_id',
    'midtrans_transaction_status',
    'midtrans_fraud_status',
    'midtrans_snap_token',
    'midtrans_redirect_url',
    'midtrans_payload',
])]
class Bill extends Model
{
    /** @use HasFactory<BillFactory> */
    use HasAuditUsers, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => BillStatus::Pending->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_id' => 'integer',
            'bill_amount' => 'decimal:2',
            'status' => BillStatus::class,
            'due_date' => 'date',
            'payment_date' => 'datetime',
            'midtrans_transaction_status' => MidtransTransactionStatus::class,
            'midtrans_fraud_status' => MidtransFraudStatus::class,
            'midtrans_payload' => 'array',
        ];
    }

    /**
     * Get the invoice that owns this bill.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
