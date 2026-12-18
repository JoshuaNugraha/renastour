<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SettingService
{
    /**
     * Default setting values matching the initial Renas Tour content.
     *
     * @var array{address: string, whatsapp: string, phone: string, maps: string, about_us: string, email: string}
     */
    public const array DEFAULT_ATTRIBUTES = [
        'address' => 'Jl. Jenderal Sudirman Kav. 45, Jakarta Selatan 12930',
        'whatsapp' => '+62 812-8800-9911',
        'phone' => '+62 21-5550-1234',
        'maps' => 'https://maps.google.com/?q=Jl.+Jenderal+Sudirman+Kav.+45,+Jakarta+Selatan',
        'about_us' => 'Renas Tour menghadirkan perjalanan luar negeri yang hangat, nyaman, dan terencana rapi ke Singapura, Thailand, serta Vietnam.',
        'email' => 'halo@renastour.id',
    ];

    /**
     * Retrieve the primary site setting record.
     */
    public function getCurrent(): ?Setting
    {
        return Setting::query()->oldest('id')->first();
    }

    /**
     * Build the Filament form state for the primary site setting record.
     *
     * @return array<string, mixed>
     */
    public function getFormState(?Setting $setting = null): array
    {
        $resolvedSetting = $setting ?? $this->getCurrent();

        if ($resolvedSetting === null) {
            return self::DEFAULT_ATTRIBUTES;
        }

        return [
            ...self::DEFAULT_ATTRIBUTES,
            ...$resolvedSetting->only($resolvedSetting->getFillable()),
        ];
    }

    /**
     * Update the primary site setting record (creating it if missing) inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function updateCurrent(array $validatedData): Setting
    {
        $setting = $this->getCurrent() ?? new Setting;
        $settingData = Arr::only($validatedData, $setting->getFillable());

        return $this->update($setting, $settingData);
    }

    /**
     * Update the given setting record inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function update(Setting $setting, array $validatedData): Setting
    {
        return DB::transaction(static function () use ($setting, $validatedData): Setting {
            $setting->fill($validatedData);
            $setting->save();

            return $setting->refresh();
        });
    }

    /**
     * Build the normalized setting payload for the current site setting.
     *
     * @return array{
     *     address: string,
     *     whatsapp: string,
     *     phone: ?string,
     *     maps: ?string,
     *     about_us: string,
     *     email: string,
     *     whatsapp_url: string
     * }
     */
    public function getVisitorPayload(): array
    {
        return $this->formatVisitorPayload($this->getCurrent());
    }

    /**
     * Format a loaded (or null) setting record into the visitor layout payload without querying.
     *
     * @return array{
     *     address: string,
     *     whatsapp: string,
     *     phone: ?string,
     *     maps: ?string,
     *     about_us: string,
     *     email: string,
     *     whatsapp_url: string
     * }
     */
    public function formatVisitorPayload(?Setting $setting): array
    {
        $address = $this->filledOrDefault($setting?->address, self::DEFAULT_ATTRIBUTES['address']);
        $whatsapp = $this->filledOrDefault($setting?->whatsapp, self::DEFAULT_ATTRIBUTES['whatsapp']);
        $phone = $this->normalizeNullableString($setting?->phone);
        $maps = $this->sanitizeHttpUrl($setting?->maps);
        $aboutUs = $this->filledOrDefault($setting?->about_us, self::DEFAULT_ATTRIBUTES['about_us']);
        $email = $this->filledOrDefault($setting?->email, self::DEFAULT_ATTRIBUTES['email']);

        return [
            'address' => $address,
            'whatsapp' => $whatsapp,
            'phone' => $phone,
            'maps' => $maps,
            'about_us' => $aboutUs,
            'email' => $email,
            'whatsapp_url' => $this->buildWhatsappUrl($setting, 'Halo Renas Tour, saya ingin konsultasi paket tour.'),
        ];
    }

    /**
     * Build a safe wa.me link with an encoded prefilled message.
     */
    public function buildWhatsappUrl(?Setting $setting, string $message): string
    {
        $rawWhatsapp = $this->filledOrDefault($setting?->whatsapp, self::DEFAULT_ATTRIBUTES['whatsapp']);
        $normalizedDigits = $this->normalizeWhatsappDigits($rawWhatsapp);

        if ($normalizedDigits === '') {
            $normalizedDigits = $this->normalizeWhatsappDigits(self::DEFAULT_ATTRIBUTES['whatsapp']);
        }

        return 'https://wa.me/'.$normalizedDigits.'?text='.rawurlencode($message);
    }

    /**
     * Convert a phone/WhatsApp string into wa.me-compatible digits.
     */
    public function normalizeWhatsappDigits(?string $whatsapp): string
    {
        if ($whatsapp === null) {
            return '';
        }

        $digitsOnly = preg_replace('/\D+/', '', $whatsapp) ?? '';

        if ($digitsOnly === '') {
            return '';
        }

        if (str_starts_with($digitsOnly, '0')) {
            return '62'.substr($digitsOnly, 1);
        }

        return $digitsOnly;
    }

    /**
     * Allow only absolute HTTP/HTTPS URLs.
     */
    public function sanitizeHttpUrl(?string $url): ?string
    {
        $trimmedUrl = $this->normalizeNullableString($url);

        if ($trimmedUrl === null) {
            return null;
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

    private function filledOrDefault(?string $value, string $defaultValue): string
    {
        $trimmedValue = $this->normalizeNullableString($value);

        return $trimmedValue ?? $defaultValue;
    }

    private function normalizeNullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmedValue = trim($value);

        return $trimmedValue === '' ? null : $trimmedValue;
    }
}
