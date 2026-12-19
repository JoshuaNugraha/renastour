<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VisitorTourDetailRequest extends FormRequest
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
            'slug' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function requestedSlug(): ?string
    {
        $slug = $this->validated('slug');

        if (! is_string($slug)) {
            return null;
        }

        $trimmedSlug = trim($slug);

        return $trimmedSlug === '' ? null : $trimmedSlug;
    }
}
