<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PageKey;
use App\Models\Page;
use App\Models\Setting;
use App\Rules\SafeLinkUrl;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FooterSettingService
{
    /**
     * Default navigation link column seeded from the initial footer layout.
     *
     * @var array{
     *     title: string,
     *     items: list<array{sequence: int, label: string, url: string}>
     * }
     */
    public const array DEFAULT_NAVIGATION = [
        'title' => 'Navigasi',
        'items' => [
            [
                'sequence' => 1,
                'label' => 'Home',
                'url' => '/',
            ],
            [
                'sequence' => 2,
                'label' => 'Paket Tour',
                'url' => '/tours',
            ],
            [
                'sequence' => 3,
                'label' => 'Gallery',
                'url' => '/gallery',
            ],
            [
                'sequence' => 4,
                'label' => 'Company Profile',
                'url' => '/company-profile',
            ],
        ],
    ];

    /**
     * Default popular destination links column seeded from the initial footer layout.
     *
     * @var array{
     *     title: string,
     *     items: list<array{sequence: int, label: string, url: string}>
     * }
     */
    public const array DEFAULT_DESTINATIONS = [
        'title' => 'Destinasi Populer',
        'items' => [
            [
                'sequence' => 1,
                'label' => 'Singapore',
                'url' => '/tours?cat=Singapore',
            ],
            [
                'sequence' => 2,
                'label' => 'Thailand',
                'url' => '/tours?cat=Thailand',
            ],
            [
                'sequence' => 3,
                'label' => 'Vietnam',
                'url' => '/tours?cat=Vietnam',
            ],
            [
                'sequence' => 4,
                'label' => 'Singapore Iconic 4H3M',
                'url' => '/tour-detail',
            ],
        ],
    ];

    /**
     * Default contact column heading and operating hours seeded from the initial footer layout.
     *
     * @var array{title: string, operating_hours: string}
     */
    public const array DEFAULT_CONTACT = [
        'title' => 'Hubungi Kami',
        'operating_hours' => 'Senin – Sabtu, 09.00 – 18.00 WIB',
    ];

    /**
     * Default payment methods strip seeded from the initial footer layout.
     *
     * @var array{
     *     label: string,
     *     methods: list<array{sequence: int, name: string}>
     * }
     */
    public const array DEFAULT_PAYMENT = [
        'label' => 'Metode Pembayaran Resmi:',
        'methods' => [
            ['sequence' => 1, 'name' => 'BCA'],
            ['sequence' => 2, 'name' => 'MANDIRI'],
            ['sequence' => 3, 'name' => 'BNI'],
            ['sequence' => 4, 'name' => 'QRIS'],
            ['sequence' => 5, 'name' => 'VISA'],
            ['sequence' => 6, 'name' => 'MASTERCARD'],
        ],
    ];

    /**
     * Default bottom bar copy seeded from the initial footer layout.
     *
     * @var array{copyright_text: string, tagline: string}
     */
    public const array DEFAULT_BOTTOM = [
        'copyright_text' => '© 2026 PT Renas Tour & Travel. Seluruh hak cipta dilindungi.',
        'tagline' => 'Singapura • Thailand • Vietnam',
    ];

    public function __construct(private readonly SettingService $settingService) {}

    /**
     * Retrieve the Footer page configuration record.
     */
    public function getFooterPage(): ?Page
    {
        return Page::query()->where('page', PageKey::Footer)->first();
    }

    /**
     * Seed all default footer sections idempotently without overwriting existing edits.
     */
    public function seedDefaultFooterPage(): Page
    {
        return DB::transaction(static function (): Page {
            $footerPage = Page::query()->firstOrNew(['page' => PageKey::Footer]);
            $content = is_array($footerPage->content) ? $footerPage->content : [];
            $defaultSections = [
                'navigation' => self::DEFAULT_NAVIGATION,
                'destinations' => self::DEFAULT_DESTINATIONS,
                'contact' => self::DEFAULT_CONTACT,
                'payment' => self::DEFAULT_PAYMENT,
                'bottom' => self::DEFAULT_BOTTOM,
            ];

            $hasChanges = ! $footerPage->exists;

            foreach ($defaultSections as $sectionKey => $defaultValue) {
                if ($footerPage->exists && array_key_exists($sectionKey, $content)) {
                    continue;
                }

                $content[$sectionKey] = $defaultValue;
                $hasChanges = true;
            }

            if ($hasChanges) {
                $footerPage->content = $content;
                $footerPage->save();
            }

            return $footerPage;
        });
    }

    /**
     * Build the Filament form state for all Footer sections.
     *
     * @return array{
     *     footer: array{
     *         navigation: array{title: string, items: list<array{sequence: int, label: string, url: string}>},
     *         destinations: array{title: string, items: list<array{sequence: int, label: string, url: string}>},
     *         contact: array{title: string, operating_hours: ?string},
     *         payment: array{label: ?string, methods: list<array{sequence: int, name: string}>},
     *         bottom: array{copyright_text: string, tagline: ?string}
     *     }
     * }
     */
    public function getFormState(?Page $footerPage = null): array
    {
        $resolvedPage = $footerPage ?? $this->getFooterPage();
        $content = is_array($resolvedPage?->content) ? $resolvedPage->content : [];

        $rawNavigation = is_array($content['navigation'] ?? null) ? $content['navigation'] : [
            'title' => self::DEFAULT_NAVIGATION['title'],
            'items' => [],
        ];

        $rawDestinations = is_array($content['destinations'] ?? null) ? $content['destinations'] : [
            'title' => self::DEFAULT_DESTINATIONS['title'],
            'items' => [],
        ];

        $rawContact = is_array($content['contact'] ?? null) ? $content['contact'] : self::DEFAULT_CONTACT;

        $rawPayment = is_array($content['payment'] ?? null) ? $content['payment'] : [
            'label' => self::DEFAULT_PAYMENT['label'],
            'methods' => [],
        ];

        $rawBottom = is_array($content['bottom'] ?? null) ? $content['bottom'] : self::DEFAULT_BOTTOM;

        return [
            'footer' => [
                'navigation' => $this->normalizeLinkSection($rawNavigation, self::DEFAULT_NAVIGATION['title']),
                'destinations' => $this->normalizeLinkSection($rawDestinations, self::DEFAULT_DESTINATIONS['title']),
                'contact' => $this->normalizeContact($rawContact),
                'payment' => $this->normalizePayment($rawPayment),
                'bottom' => $this->normalizeBottom($rawBottom),
            ],
        ];
    }

    /**
     * Persist both the primary site setting and the Footer page JSON content atomically.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function updateSettingAndFooter(Page $footerPage, array $validatedData): Page
    {
        return DB::transaction(function () use ($footerPage, $validatedData): Page {
            $fillable = (new Setting)->getFillable();
            $settingData = Arr::only($validatedData, $fillable);
            $settingChanged = false;

            if ($settingData !== []) {
                $previousSetting = $this->settingService->getCurrent();
                $previousAttributes = $previousSetting?->only($fillable);
                $updatedSetting = $this->settingService->updateCurrent($settingData);
                $settingChanged = $previousSetting === null || $previousAttributes !== $updatedSetting->only($fillable);
            }

            $previousContent = $footerPage->content;
            $updatedFooterPage = $this->updateFooter($validatedData, $footerPage) ?? $footerPage->refresh();

            if ($settingChanged && $previousContent === $updatedFooterPage->content) {
                $updatedFooterPage->setUpdatedAt($updatedFooterPage->freshTimestamp());
                $authenticatedUserId = Auth::id();

                if ($authenticatedUserId !== null) {
                    $updatedFooterPage->setAttribute('update_by', (int) $authenticatedUserId);
                }

                $updatedFooterPage->save();
                $updatedFooterPage->refresh();
            }

            return $updatedFooterPage;
        });
    }

    /**
     * Persist the Footer page JSON content atomically from validated setting form data.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function updateFooter(array $validatedData, ?Page $targetPage = null): ?Page
    {
        if (! array_key_exists('footer', $validatedData) || ! is_array($validatedData['footer'])) {
            return null;
        }

        /** @var array<string, mixed> $rawFooter */
        $rawFooter = $validatedData['footer'];

        $hasNavigation = array_key_exists('navigation', $rawFooter) && is_array($rawFooter['navigation']);
        $hasDestinations = array_key_exists('destinations', $rawFooter) && is_array($rawFooter['destinations']);
        $hasContact = array_key_exists('contact', $rawFooter) && is_array($rawFooter['contact']);
        $hasPayment = array_key_exists('payment', $rawFooter) && is_array($rawFooter['payment']);
        $hasBottom = array_key_exists('bottom', $rawFooter) && is_array($rawFooter['bottom']);

        if (! $hasNavigation && ! $hasDestinations && ! $hasContact && ! $hasPayment && ! $hasBottom) {
            return null;
        }

        return DB::transaction(function () use (
            $targetPage,
            $rawFooter,
            $hasNavigation,
            $hasDestinations,
            $hasContact,
            $hasPayment,
            $hasBottom,
        ): Page {
            $footerPage = $targetPage ?? Page::query()->firstOrNew(['page' => PageKey::Footer]);
            $updatedContent = is_array($footerPage->content) ? $footerPage->content : [];

            if ($hasNavigation) {
                $updatedContent['navigation'] = $this->normalizeLinkSection(
                    $rawFooter['navigation'],
                    self::DEFAULT_NAVIGATION['title'],
                );
            }

            if ($hasDestinations) {
                $updatedContent['destinations'] = $this->normalizeLinkSection(
                    $rawFooter['destinations'],
                    self::DEFAULT_DESTINATIONS['title'],
                );
            }

            if ($hasContact) {
                $updatedContent['contact'] = $this->normalizeContact($rawFooter['contact']);
            }

            if ($hasPayment) {
                $updatedContent['payment'] = $this->normalizePayment($rawFooter['payment']);
            }

            if ($hasBottom) {
                $updatedContent['bottom'] = $this->normalizeBottom($rawFooter['bottom']);
            }

            $footerPage->page = PageKey::Footer;
            $footerPage->content = $updatedContent;
            $footerPage->save();

            return $footerPage->refresh();
        });
    }

    /**
     * Build the sanitized footer payload for the visitor layout.
     *
     * @return array{
     *     navigation: array{title: string, items: list<array{label: string, url: string, is_external: bool}>},
     *     destinations: array{title: string, items: list<array{label: string, url: string, is_external: bool}>},
     *     contact: array{title: string, operating_hours: ?string},
     *     payment: array{label: ?string, methods: list<string>},
     *     bottom: array{copyright_text: string, tagline: ?string}
     * }
     */
    public function getVisitorPayload(?Page $footerPage = null): array
    {
        $resolvedPage = $footerPage ?? $this->getFooterPage();
        $content = is_array($resolvedPage?->content) ? $resolvedPage->content : [];

        $navigationSection = $resolvedPage !== null && array_key_exists('navigation', $content) && is_array($content['navigation'])
            ? $this->normalizeLinkSection($content['navigation'], self::DEFAULT_NAVIGATION['title'])
            : self::DEFAULT_NAVIGATION;

        $destinationsSection = $resolvedPage !== null && array_key_exists('destinations', $content) && is_array($content['destinations'])
            ? $this->normalizeLinkSection($content['destinations'], self::DEFAULT_DESTINATIONS['title'])
            : self::DEFAULT_DESTINATIONS;

        $contactSection = $resolvedPage !== null && array_key_exists('contact', $content) && is_array($content['contact'])
            ? $this->normalizeContact($content['contact'])
            : self::DEFAULT_CONTACT;

        $paymentSection = $resolvedPage !== null && array_key_exists('payment', $content) && is_array($content['payment'])
            ? $this->normalizePayment($content['payment'])
            : self::DEFAULT_PAYMENT;

        $bottomSection = $resolvedPage !== null && array_key_exists('bottom', $content) && is_array($content['bottom'])
            ? $this->normalizeBottom($content['bottom'])
            : self::DEFAULT_BOTTOM;

        return [
            'navigation' => [
                'title' => $navigationSection['title'],
                'items' => $this->resolveVisitorLinks($navigationSection['items']),
            ],
            'destinations' => [
                'title' => $destinationsSection['title'],
                'items' => $this->resolveVisitorLinks($destinationsSection['items']),
            ],
            'contact' => $contactSection,
            'payment' => [
                'label' => $paymentSection['label'],
                'methods' => array_column($paymentSection['methods'], 'name'),
            ],
            'bottom' => $bottomSection,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawSection
     * @return array{title: string, items: list<array{sequence: int, label: string, url: string}>}
     */
    private function normalizeLinkSection(array $rawSection, string $defaultTitle): array
    {
        $title = $this->normalizeNullableString($rawSection['title'] ?? null) ?? $defaultTitle;
        $rawItems = is_array($rawSection['items'] ?? null) ? $rawSection['items'] : [];

        $items = [];

        foreach (array_values($rawItems) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = $this->normalizeNullableString($item['label'] ?? null);
            $url = $this->normalizeNullableString($item['url'] ?? null);

            if ($label === null || $url === null) {
                continue;
            }

            $items[] = [
                'sequence' => count($items) + 1,
                'label' => $label,
                'url' => $url,
            ];
        }

        return [
            'title' => $title,
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawContact
     * @return array{title: string, operating_hours: ?string}
     */
    private function normalizeContact(array $rawContact): array
    {
        return [
            'title' => $this->normalizeNullableString($rawContact['title'] ?? null) ?? self::DEFAULT_CONTACT['title'],
            'operating_hours' => $this->normalizeNullableString($rawContact['operating_hours'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $rawPayment
     * @return array{label: ?string, methods: list<array{sequence: int, name: string}>}
     */
    private function normalizePayment(array $rawPayment): array
    {
        $rawMethods = is_array($rawPayment['methods'] ?? null) ? $rawPayment['methods'] : [];
        $methods = [];

        foreach (array_values($rawMethods) as $method) {
            if (! is_array($method)) {
                continue;
            }

            $name = $this->normalizeNullableString($method['name'] ?? null);

            if ($name === null) {
                continue;
            }

            $methods[] = [
                'sequence' => count($methods) + 1,
                'name' => $name,
            ];
        }

        return [
            'label' => $this->normalizeNullableString($rawPayment['label'] ?? null),
            'methods' => $methods,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawBottom
     * @return array{copyright_text: string, tagline: ?string}
     */
    private function normalizeBottom(array $rawBottom): array
    {
        return [
            'copyright_text' => $this->normalizeNullableString($rawBottom['copyright_text'] ?? null) ?? self::DEFAULT_BOTTOM['copyright_text'],
            'tagline' => $this->normalizeNullableString($rawBottom['tagline'] ?? null),
        ];
    }

    /**
     * @param  list<array{sequence: int, label: string, url: string}>  $links
     * @return list<array{label: string, url: string, is_external: bool}>
     */
    private function resolveVisitorLinks(array $links): array
    {
        $resolvedLinks = [];

        foreach ($links as $link) {
            $safeUrl = SafeLinkUrl::sanitize($link['url']);

            if ($safeUrl === null) {
                continue;
            }

            $resolvedLinks[] = [
                'label' => $link['label'],
                'url' => $safeUrl,
                'is_external' => ! str_starts_with($safeUrl, '/'),
            ];
        }

        return $resolvedLinks;
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmedValue = trim($value);

        return $trimmedValue === '' ? null : $trimmedValue;
    }
}
