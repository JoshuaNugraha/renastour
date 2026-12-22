<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\MidtransFraudStatus;
use App\Enums\MidtransTransactionStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MidtransNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'order_id' => ['required', 'string', 'max:100'],
            'status_code' => ['required', 'string', 'max:10'],
            'gross_amount' => ['required', 'string', 'max:50'],
            'signature_key' => ['required', 'string', 'max:255'],
            'transaction_status' => ['required', 'string', Rule::enum(MidtransTransactionStatus::class)],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'fraud_status' => ['nullable', 'string', Rule::enum(MidtransFraudStatus::class)],
            'payment_type' => ['nullable', 'string', 'max:50'],
            'settlement_time' => ['nullable', 'string', 'max:50'],
            'transaction_time' => ['nullable', 'string', 'max:50'],
            'expiry_time' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'max:10'],
            'status_message' => ['nullable', 'string', 'max:255'],
            'bank' => ['nullable', 'string', 'max:50'],
            'masked_card' => ['nullable', 'string', 'max:50'],
            'card_type' => ['nullable', 'string', 'max:50'],
            'bill_key' => ['nullable', 'string', 'max:100'],
            'biller_code' => ['nullable', 'string', 'max:50'],
            'permata_va_number' => ['nullable', 'string', 'max:100'],
            'payment_code' => ['nullable', 'string', 'max:100'],
            'store' => ['nullable', 'string', 'max:50'],
            'acquirer' => ['nullable', 'string', 'max:50'],
            'issuer' => ['nullable', 'string', 'max:50'],
            'va_numbers' => ['nullable', 'array'],
            'va_numbers.*.bank' => ['nullable', 'string', 'max:50'],
            'va_numbers.*.va_number' => ['nullable', 'string', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        $statusCode = $this->input('status_code');
        if (! is_string($statusCode) && is_numeric($statusCode)) {
            $normalized['status_code'] = (string) $statusCode;
        }

        $grossAmount = $this->input('gross_amount');
        if (! is_string($grossAmount) && is_numeric($grossAmount)) {
            $normalized['gross_amount'] = (string) $grossAmount;
        }

        if (is_string($this->input('transaction_status'))) {
            $normalized['transaction_status'] = strtolower(trim($this->input('transaction_status')));
        }

        if (is_string($this->input('fraud_status'))) {
            $trimmedFraudStatus = strtolower(trim($this->input('fraud_status')));
            $normalized['fraud_status'] = $trimmedFraudStatus === '' ? null : $trimmedFraudStatus;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }
}
