<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\HasAuditUsers;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'no_form',
    'invoice_datetime',
    'user_id',
    'tour_id',
    'tour_variant_id',
    'booker_name',
    'booker_email',
    'booker_phone',
    'total_adult',
    'total_child',
    'price_adult',
    'price_child',
    'status',
    'total_amount',
    'tax_invoice_number',
    'tax_invoice_date',
    'total_tax',
    'discount1',
    'discount1_text',
    'discount2',
    'discount2_text',
    'total_discount',
    'subtotal_amount',
    'outstanding_amount',
    'payment_amount',
    'return_amount',
    'due_date',
    'note',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasAuditUsers, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'total_adult' => 0,
        'total_child' => 0,
        'price_adult' => 0,
        'price_child' => 0,
        'status' => InvoiceStatus::Pending->value,
        'total_amount' => 0,
        'total_tax' => 0,
        'discount1' => 0,
        'discount2' => 0,
        'total_discount' => 0,
        'subtotal_amount' => 0,
        'outstanding_amount' => 0,
        'payment_amount' => 0,
        'return_amount' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_datetime' => 'datetime',
            'user_id' => 'integer',
            'tour_id' => 'integer',
            'tour_variant_id' => 'integer',
            'total_adult' => 'integer',
            'total_child' => 'integer',
            'price_adult' => 'decimal:2',
            'price_child' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'total_amount' => 'decimal:2',
            'tax_invoice_date' => 'date',
            'total_tax' => 'decimal:2',
            'discount1' => 'decimal:2',
            'discount2' => 'decimal:2',
            'total_discount' => 'decimal:2',
            'subtotal_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'payment_amount' => 'decimal:2',
            'return_amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    /**
     * Get the customer user who owns this invoice.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the booked tour package.
     *
     * @return BelongsTo<Tour, $this>
     */
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class, 'tour_id');
    }

    /**
     * Get the selected departure variant, if applicable.
     *
     * @return BelongsTo<TourVariant, $this>
     */
    public function tourVariant(): BelongsTo
    {
        return $this->belongsTo(TourVariant::class, 'tour_variant_id');
    }

    /**
     * Get the passenger line details belonging to this invoice.
     *
     * @return HasMany<InvoiceDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(InvoiceDetail::class, 'invoice_id');
    }

    /**
     * Get all billing/payment records belonging to this invoice.
     *
     * @return HasMany<Bill, $this>
     */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'invoice_id');
    }

    /**
     * Get the latest bill generated for this invoice.
     *
     * @return HasOne<Bill, $this>
     */
    public function latestBill(): HasOne
    {
        return $this->hasOne(Bill::class, 'invoice_id')->latestOfMany();
    }
}
