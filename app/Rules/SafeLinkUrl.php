<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class SafeLinkUrl implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || self::sanitize($value) === null) {
            $fail('The :attribute field must be a valid internal path (starting with /) or an http/https URL.');
        }
    }

    /**
     * Return a sanitized root-relative path or absolute HTTP/HTTPS URL, or null if unsafe.
     */
    public static function sanitize(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmedUrl = trim($url);

        if ($trimmedUrl === '') {
            return null;
        }

        if (str_starts_with($trimmedUrl, '/')) {
            return preg_match('/^\/(?!\/)[^\s]*$/', $trimmedUrl) === 1 ? $trimmedUrl : null;
        }

        if (filter_var($trimmedUrl, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = parse_url($trimmedUrl, PHP_URL_SCHEME);

        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https'], true)) {
            return null;
        }

        return $trimmedUrl;
    }
}
