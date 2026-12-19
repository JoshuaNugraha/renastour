<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VisitorTourFilterRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:120'],
            'cat' => ['nullable', 'string', 'max:120'],
            'month' => ['nullable', 'string', 'max:20'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, cat: ?string, month: ?string, page: int}
     */
    public function filterParams(): array
    {
        $validated = $this->validated();

        return [
            'q' => $this->normalizeFilterValue($validated['q'] ?? null),
            'cat' => $this->normalizeFilterValue($validated['cat'] ?? null),
            'month' => $this->normalizeFilterValue($validated['month'] ?? null),
            'page' => isset($validated['page']) ? max(1, (int) $validated['page']) : 1,
        ];
    }

    private function normalizeFilterValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmedValue = trim($value);

        return $trimmedValue === '' ? null : $trimmedValue;
    }
}
