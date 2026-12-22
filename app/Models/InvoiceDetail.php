<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PassengerType;
use App\Models\Concerns\HasAuditUsers;
use Database\Factories\InvoiceDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invoice_id',
    'passenger_type',
    'passenger_name',
    'passenger_info',
])]
class InvoiceDetail extends Model
{
    /** @use HasFactory<InvoiceDetailFactory> */
    use HasAuditUsers, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_id' => 'integer',
            'passenger_type' => PassengerType::class,
            'passenger_info' => 'array',
        ];
    }

    /**
     * Get the parent invoice for this passenger detail.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
