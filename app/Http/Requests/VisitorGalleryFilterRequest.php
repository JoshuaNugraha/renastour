<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VisitorGalleryFilterRequest extends FormRequest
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
            'cat' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array{cat: ?string}
     */
    public function filterParams(): array
    {
        $validated = $this->validated();

        return [
            'cat' => $this->normalizeFilterValue($validated['cat'] ?? null),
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
