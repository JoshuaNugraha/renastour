<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PageKey;
use App\Enums\StatTone;
use App\Models\Page;
use App\Rules\SafeLinkUrl;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RalphJSmit\Laravel\SEO\SchemaCollection;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CompanyProfileSettingService
{
    public const string DEFAULT_STORY_IMAGE_ASSET = 'assets/images/travelers-group.jpg';

    /**
     * Default banner section seeded from the visitor /company-profile page.
     *
     * @var array{title: string, subtitle: string}
     */
    public const array DEFAULT_BANNER = [
        'title' => 'Tentang Renas Tour',
        'subtitle' => 'Mengenal perjalanan, visi, dan komitmen layanan PT Renas Tour & Travel sebagai mitra wisata Asia Tenggara Anda sejak 2016.',
    ];

    /**
     * Default company story section seeded from the visitor /company-profile page.
     *
     * @var array{
     *     title: string,
     *     title_highlight: string,
     *     body: string,
     *     cta_label: string,
     *     cta_url: string,
     *     image_alt: string
     * }
     */
    public const array DEFAULT_STORY = [
        'title' => 'Menghadirkan Liburan yang',
        'title_highlight' => 'Terencana & Hangat',
        'body' => "Berdiri di Jakarta sejak tahun 2016, PT Renas Tour & Travel hadir untuk memberikan pengalaman perjalanan luar negeri yang terang, jujur, dan nyaman bagi keluarga maupun rombongan perusahaan Indonesia.\n\nDengan fokus destinasi unggulan di Singapura, Thailand, dan Vietnam, kami bermitra langsung dengan maskapai internasional, jaringan hotel berbintang, serta pemandu lokal berpengalaman.",
        'cta_label' => 'Lihat Paket Tour Kami',
        'cta_url' => '/tours',
        'image_alt' => 'Sahabat Renas Tour',
    ];

    /**
     * Default company statistics seeded from the visitor /company-profile page.
     *
     * @var list<array{sequence: int, value: string, label: string, tone: string}>
     */
    public const array DEFAULT_STATS = [
        [
            'sequence' => 1,
            'value' => '10+',
            'label' => 'Tahun pengalaman mendampingi wisatawan',
            'tone' => StatTone::Azure->value,
        ],
        [
            'sequence' => 2,
            'value' => '14.500+',
            'label' => 'Peserta berangkat dengan aman & nyaman',
            'tone' => StatTone::Azure->value,
        ],
        [
            'sequence' => 3,
            'value' => '98%',
            'label' => 'Tingkat kepuasan & rekomendasi pelanggan',
            'tone' => StatTone::Azure->value,
        ],
        [
            'sequence' => 4,
            'value' => '24 / 7',
            'label' => 'Dukungan operasional selama perjalanan',
            'tone' => StatTone::Gold->value,
        ],
    ];

    /**
     * Default vision, mission, and office information cards seeded from the visitor /company-profile page.
     *
     * @var list<array{sequence: int, title: string, description: string}>
     */
    public const array DEFAULT_CARDS = [
        [
            'sequence' => 1,
            'title' => 'Visi Kami',
            'description' => 'Menjadi biro perjalanan Asia pilihan utama keluarga dan korporasi Indonesia melalui keandalan jadwal serta keramahan layanan.',
        ],
        [
            'sequence' => 2,
            'title' => 'Misi Kami',
            'description' => 'Menyusun itinerary yang seimbang, menyajikan rincian biaya yang transparan, dan memberikan pendampingan penuh sejak keberangkatan hingga pulang.',
        ],
        [
            'sequence' => 3,
            'title' => 'Kantor Pusat Jakarta',
            'description' => "PT Renas Tour & Travel\nJl. Jenderal Sudirman Kav. 45, Jakarta Selatan 12930\nWhatsApp: +62 812-8800-9911",
        ],
    ];

    public function __construct(private readonly SeoService $seoService) {}

    /**
     * Retrieve the Company Profile page configuration record with media eager loaded.
     */
    public function getCompanyProfilePage(): ?Page
    {
        return Page::query()
            ->with('media')
            ->where('page', PageKey::CompanyProfile)
            ->first();
    }

    /**
     * Seed all default Company Profile sections and story image idempotently without overwriting existing edits.
     */
    public function seedDefaultCompanyProfilePage(): Page
    {
        return DB::transaction(function (): Page {
            $companyProfilePage = Page::query()->firstOrNew(['page' => PageKey::CompanyProfile]);
            $wasExisting = $companyProfilePage->exists;
            $content = is_array($companyProfilePage->content) ? $companyProfilePage->content : [];
            $shouldSeedStoryImage = ! $wasExisting || ! array_key_exists('story', $content);

            $defaultSections = [
                'banner' => self::DEFAULT_BANNER,
                'story' => self::DEFAULT_STORY,
                'stats' => self::DEFAULT_STATS,
                'cards' => self::DEFAULT_CARDS,
            ];

            $hasChanges = ! $wasExisting;

            foreach ($defaultSections as $sectionKey => $defaultValue) {
                if ($wasExisting && array_key_exists($sectionKey, $content)) {
                    continue;
                }

                $content[$sectionKey] = $defaultValue;
                $hasChanges = true;
            }

            if ($hasChanges) {
                $companyProfilePage->content = $content;
                $companyProfilePage->save();
            }

            if ($shouldSeedStoryImage && $companyProfilePage->getCompanyProfileStoryMedia() === null) {
                $sourcePath = public_path(self::DEFAULT_STORY_IMAGE_ASSET);

                if (File::exists($sourcePath)) {
                    $altText = $this->resolveStoryImageAlt($companyProfilePage);

                    $companyProfilePage
                        ->addMedia($sourcePath)
                        ->preservingOriginal()
                        ->usingName($altText)
                        ->usingFileName(basename(self::DEFAULT_STORY_IMAGE_ASSET))
                        ->withCustomProperties(['alt' => $altText])
                        ->toMediaCollection(Page::COMPANY_PROFILE_STORY_IMAGE_COLLECTION, 'public');
                }
            }

            return $companyProfilePage->refresh();
        });
    }

    /**
     * Build the Filament form state for all Company Profile sections.
     *
     * @return array{
     *     company_profile: array{
     *         banner: array{title: string, subtitle: ?string},
     *         story: array{
     *             title: string,
     *             title_highlight: ?string,
     *             body: string,
     *             cta_label: ?string,
     *             cta_url: ?string,
     *             image_alt: ?string
     *         },
     *         stats: list<array{sequence: int, value: string, label: string, tone: string}>,
     *         cards: list<array{sequence: int, title: string, description: string}>
     *     }
     * }
     */
    public function getFormState(?Page $companyProfilePage = null): array
    {
        $resolvedPage = $companyProfilePage ?? $this->getCompanyProfilePage();
        $content = is_array($resolvedPage?->content) ? $resolvedPage->content : [];

        $rawBanner = is_array($content['banner'] ?? null) ? $content['banner'] : self::DEFAULT_BANNER;
        $rawStory = is_array($content['story'] ?? null) ? $content['story'] : self::DEFAULT_STORY;
        $rawStats = array_key_exists('stats', $content) && is_array($content['stats'])
            ? $content['stats']
            : [];
        $rawCards = array_key_exists('cards', $content) && is_array($content['cards'])
            ? $content['cards']
            : [];

        return [
            'company_profile' => [
                'banner' => $this->normalizeBanner($rawBanner),
                'story' => $this->normalizeStory($rawStory),
                'stats' => $this->normalizeStats($rawStats),
                'cards' => $this->normalizeCards($rawCards),
            ],
        ];
    }

    /**
     * Persist the Company Profile page JSON content atomically from validated setting form data.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function updateCompanyProfile(Page $companyProfilePage, array $validatedData): Page
    {
        if (! array_key_exists('company_profile', $validatedData) || ! is_array($validatedData['company_profile'])) {
            return $companyProfilePage->refresh();
        }

        /** @var array<string, mixed> $rawCompanyProfile */
        $rawCompanyProfile = $validatedData['company_profile'];

        $hasBanner = array_key_exists('banner', $rawCompanyProfile) && is_array($rawCompanyProfile['banner']);
        $hasStory = array_key_exists('story', $rawCompanyProfile) && is_array($rawCompanyProfile['story']);
        $hasStats = array_key_exists('stats', $rawCompanyProfile) && is_array($rawCompanyProfile['stats']);
        $hasCards = array_key_exists('cards', $rawCompanyProfile) && is_array($rawCompanyProfile['cards']);

        if (! $hasBanner && ! $hasStory && ! $hasStats && ! $hasCards) {
            return $companyProfilePage->refresh();
        }

        return DB::transaction(function () use (
            $companyProfilePage,
            $rawCompanyProfile,
            $hasBanner,
            $hasStory,
            $hasStats,
            $hasCards,
        ): Page {
            $updatedContent = is_array($companyProfilePage->content) ? $companyProfilePage->content : [];

            if ($hasBanner) {
                $updatedContent['banner'] = $this->normalizeBanner($rawCompanyProfile['banner']);
            }

            if ($hasStory) {
                $updatedContent['story'] = $this->normalizeStory($rawCompanyProfile['story']);
            }

            if ($hasStats) {
                $updatedContent['stats'] = $this->normalizeStats($rawCompanyProfile['stats']);
            }

            if ($hasCards) {
                $updatedContent['cards'] = $this->normalizeCards($rawCompanyProfile['cards']);
            }

            $companyProfilePage->page = PageKey::CompanyProfile;
            $companyProfilePage->content = $updatedContent;
            $companyProfilePage->save();

            return $companyProfilePage->refresh();
        });
    }

    /**
     * Synchronize Spatie media alt metadata and audit timestamp when the story image changes.
     */
    public function syncStoryImageMetadata(Page $companyProfilePage, ?string $previousMediaUuid = null): void
    {
        $companyProfilePage->unsetRelation('media');
        $storyMedia = $companyProfilePage->getCompanyProfileStoryMedia();
        $altText = $this->resolveStoryImageAlt($companyProfilePage, null, $storyMedia);

        if ($storyMedia !== null && ($storyMedia->name !== $altText || $storyMedia->getCustomProperty('alt') !== $altText)) {
            $storyMedia->name = $altText;
            $storyMedia->setCustomProperty('alt', $altText);
            $storyMedia->saveQuietly();
        }

        if ($previousMediaUuid !== $storyMedia?->uuid) {
            $companyProfilePage->setUpdatedAt($companyProfilePage->freshTimestamp());
            $authenticatedUserId = Auth::id();

            if ($authenticatedUserId !== null) {
                $companyProfilePage->setAttribute('update_by', (int) $authenticatedUserId);
            }

            $companyProfilePage->save();
        }
    }

    /**
     * Build the sanitized Company Profile payload for the visitor /company-profile page.
     *
     * @return array{
     *     banner: array{title: string, subtitle: ?string},
     *     story: array{
     *         title: string,
     *         title_highlight: ?string,
     *         paragraphs: list<list<string>>,
     *         cta_label: ?string,
     *         cta_url: ?string,
     *         cta_is_external: bool,
     *         image_url: string,
     *         image_storage_path: ?string,
     *         image_alt: string
     *     },
     *     stats: list<array{value: string, label: string, tone: string, color: string}>,
     *     cards: list<array{title: string, lines: list<string>}>
     * }
     */
    public function getVisitorPayload(?Page $companyProfilePage = null): array
    {
        $resolvedPage = $companyProfilePage ?? $this->getCompanyProfilePage();
        $content = is_array($resolvedPage?->content) ? $resolvedPage->content : [];

        $bannerSection = $resolvedPage !== null && array_key_exists('banner', $content) && is_array($content['banner'])
            ? $this->normalizeBanner($content['banner'])
            : self::DEFAULT_BANNER;

        $storySection = $resolvedPage !== null && array_key_exists('story', $content) && is_array($content['story'])
            ? $this->normalizeStory($content['story'])
            : self::DEFAULT_STORY;

        $statsSection = $resolvedPage !== null && array_key_exists('stats', $content) && is_array($content['stats'])
            ? $this->normalizeStats($content['stats'])
            : self::DEFAULT_STATS;

        $cardsSection = $resolvedPage !== null && array_key_exists('cards', $content) && is_array($content['cards'])
            ? $this->normalizeCards($content['cards'])
            : self::DEFAULT_CARDS;

        $storyMedia = $resolvedPage?->getCompanyProfileStoryMedia();
        $safeCtaUrl = SafeLinkUrl::sanitize($storySection['cta_url']);

        $resolvedStats = [];

        foreach ($statsSection as $statItem) {
            $statTone = StatTone::tryFrom($statItem['tone']) ?? StatTone::Azure;

            $resolvedStats[] = [
                'value' => $statItem['value'],
                'label' => $statItem['label'],
                'tone' => $statTone->value,
                'color' => $statTone->cssColor(),
            ];
        }

        $resolvedCards = [];

        foreach ($cardsSection as $cardItem) {
            $lines = $this->parseLines($cardItem['description']);

            if ($lines === []) {
                continue;
            }

            $resolvedCards[] = [
                'title' => $cardItem['title'],
                'lines' => $lines,
            ];
        }

        return [
            'banner' => $bannerSection,
            'story' => [
                'title' => $storySection['title'],
                'title_highlight' => $storySection['title_highlight'],
                'paragraphs' => $this->parseParagraphs($storySection['body']),
                'cta_label' => $storySection['cta_label'],
                'cta_url' => $safeCtaUrl,
                'cta_is_external' => $safeCtaUrl !== null && ! str_starts_with($safeCtaUrl, '/'),
                'image_url' => $storyMedia?->getUrl() ?? asset(self::DEFAULT_STORY_IMAGE_ASSET),
                'image_storage_path' => $storyMedia !== null ? ltrim($storyMedia->getPathRelativeToRoot(), '/') : null,
                'image_alt' => $this->resolveStoryImageAlt($resolvedPage, $storySection, $storyMedia),
            ],
            'stats' => $resolvedStats,
            'cards' => $resolvedCards,
        ];
    }

    /**
     * Build dynamic SEO metadata for the visitor /company-profile page.
     *
     * @param  array{
     *     banner: array{title: string, subtitle: ?string},
     *     story: array{
     *         title: string,
     *         title_highlight: ?string,
     *         paragraphs: list<list<string>>,
     *         cta_label: ?string,
     *         cta_url: ?string,
     *         cta_is_external: bool,
     *         image_url: string,
     *         image_storage_path: ?string,
     *         image_alt: string
     *     },
     *     stats: list<array{value: string, label: string, tone: string, color: string}>,
     *     cards: list<array{title: string, lines: list<string>}>
     * }  $companyProfilePayload
     */
    public function buildPageSeoData(array $companyProfilePayload): SEOData
    {
        $pageUrl = route('visitor.company-profile');
        $title = $companyProfilePayload['banner']['title'];
        $description = $companyProfilePayload['banner']['subtitle']
            ?? (string) config('seo.description.fallback');
        $resolvedImage = $this->seoService->resolveImageForTag(
            $companyProfilePayload['story']['image_storage_path'],
            self::DEFAULT_STORY_IMAGE_ASSET,
        );
        $imageUrl = preg_match('/^https?:\/\//i', $resolvedImage) === 1
            ? $resolvedImage
            : asset($resolvedImage);
        $imageAlt = $companyProfilePayload['story']['image_alt'];

        $schema = SchemaCollection::initialize()->add(static fn (): array => [
            '@context' => 'https://schema.org',
            '@type' => 'AboutPage',
            'name' => $title,
            'description' => $description,
            'url' => $pageUrl,
            'primaryImageOfPage' => [
                '@type' => 'ImageObject',
                'url' => $imageUrl,
                'caption' => $imageAlt,
                'description' => $imageAlt,
            ],
        ]);

        return new SEOData(
            title: $title,
            description: $description,
            author: SeoService::DEFAULT_AUTHOR,
            image: $resolvedImage,
            url: $pageUrl,
            enableTitleSuffix: $this->seoService->shouldEnableTitleSuffix($title),
            schema: $schema,
            canonical_url: $pageUrl,
        );
    }

    /**
     * Resolve the effective Alt Text for the Company Profile story image.
     *
     * @param  ?array{image_alt?: ?string}  $normalizedStory
     */
    public function resolveStoryImageAlt(?Page $companyProfilePage, ?array $normalizedStory = null, ?Media $storyMedia = null): string
    {
        $storyAlt = $normalizedStory !== null
            ? $this->normalizeNullableString($normalizedStory['image_alt'] ?? null)
            : $this->normalizeNullableString(
                is_array($companyProfilePage?->content) && is_array($companyProfilePage->content['story'] ?? null)
                    ? ($companyProfilePage->content['story']['image_alt'] ?? null)
                    : null,
            );

        if ($storyAlt !== null) {
            return $storyAlt;
        }

        $resolvedMedia = $storyMedia ?? $companyProfilePage?->getCompanyProfileStoryMedia();
        $customAlt = $this->normalizeNullableString($resolvedMedia?->getCustomProperty('alt'));

        return $customAlt ?? self::DEFAULT_STORY['image_alt'];
    }

    /**
     * @param  array<string, mixed>  $rawBanner
     * @return array{title: string, subtitle: ?string}
     */
    private function normalizeBanner(array $rawBanner): array
    {
        return [
            'title' => $this->normalizeNullableString($rawBanner['title'] ?? null) ?? self::DEFAULT_BANNER['title'],
            'subtitle' => $this->normalizeNullableString($rawBanner['subtitle'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $rawStory
     * @return array{
     *     title: string,
     *     title_highlight: ?string,
     *     body: string,
     *     cta_label: ?string,
     *     cta_url: ?string,
     *     image_alt: ?string
     * }
     */
    private function normalizeStory(array $rawStory): array
    {
        return [
            'title' => $this->normalizeNullableString($rawStory['title'] ?? null) ?? self::DEFAULT_STORY['title'],
            'title_highlight' => $this->normalizeNullableString($rawStory['title_highlight'] ?? null),
            'body' => $this->normalizeNullableString($rawStory['body'] ?? null) ?? self::DEFAULT_STORY['body'],
            'cta_label' => $this->normalizeNullableString($rawStory['cta_label'] ?? null),
            'cta_url' => $this->normalizeNullableString($rawStory['cta_url'] ?? null),
            'image_alt' => $this->normalizeNullableString($rawStory['image_alt'] ?? null),
        ];
    }

    /**
     * @param  array<int|string, mixed>  $rawStats
     * @return list<array{sequence: int, value: string, label: string, tone: string}>
     */
    private function normalizeStats(array $rawStats): array
    {
        $stats = [];

        foreach (array_values($rawStats) as $statItem) {
            if (! is_array($statItem)) {
                continue;
            }

            $value = $this->normalizeNullableString($statItem['value'] ?? null);
            $label = $this->normalizeNullableString($statItem['label'] ?? null);

            if ($value === null || $label === null) {
                continue;
            }

            $rawTone = $statItem['tone'] ?? null;
            $toneValue = $rawTone instanceof StatTone
                ? $rawTone->value
                : (is_string($rawTone) && StatTone::tryFrom($rawTone) !== null ? $rawTone : StatTone::Azure->value);

            $stats[] = [
                'sequence' => count($stats) + 1,
                'value' => $value,
                'label' => $label,
                'tone' => $toneValue,
            ];
        }

        return $stats;
    }

    /**
     * @param  array<int|string, mixed>  $rawCards
     * @return list<array{sequence: int, title: string, description: string}>
     */
    private function normalizeCards(array $rawCards): array
    {
        $cards = [];

        foreach (array_values($rawCards) as $cardItem) {
            if (! is_array($cardItem)) {
                continue;
            }

            $title = $this->normalizeNullableString($cardItem['title'] ?? null);
            $description = $this->normalizeNullableString($cardItem['description'] ?? null);

            if ($title === null || $description === null) {
                continue;
            }

            $cards[] = [
                'sequence' => count($cards) + 1,
                'title' => $title,
                'description' => $description,
            ];
        }

        return $cards;
    }

    /**
     * @return list<list<string>>
     */
    private function parseParagraphs(string $body): array
    {
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", trim($body));

        if ($normalizedBody === '') {
            return [];
        }

        $blocks = preg_split('/\n[ \t]*\n+/', $normalizedBody);

        if (! is_array($blocks)) {
            return [];
        }

        $paragraphs = [];

        foreach ($blocks as $block) {
            $lines = $this->parseLines($block);

            if ($lines !== []) {
                $paragraphs[] = $lines;
            }
        }

        return $paragraphs;
    }

    /**
     * @return list<string>
     */
    private function parseLines(string $text): array
    {
        $normalizedText = str_replace(["\r\n", "\r"], "\n", trim($text));

        if ($normalizedText === '') {
            return [];
        }

        $lines = [];

        foreach (explode("\n", $normalizedText) as $rawLine) {
            $trimmedLine = trim($rawLine);

            if ($trimmedLine !== '') {
                $lines[] = $trimmedLine;
            }
        }

        return $lines;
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
