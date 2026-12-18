<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AvatarTone;
use App\Enums\EduIcon;
use App\Enums\PageKey;
use App\Models\Page;
use App\Models\TourCategory;
use App\Rules\SafeLinkUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HomeSettingService
{
    public const string HERO_STORAGE_DIRECTORY = 'home-heroes';

    public const int PORTAL_SLOT_COUNT = 3;

    /**
     * Default hero slides seeded for the Home page.
     *
     * @var list<array{
     *     asset_file: string,
     *     image_alt: string,
     *     kicker: string,
     *     title: string,
     *     caption: string,
     *     primary_button_label: string,
     *     primary_button_url: string,
     *     secondary_button_label: string,
     *     secondary_button_url: string
     * }>
     */
    public const array DEFAULT_HEROES = [
        [
            'asset_file' => 'singapore-hero.jpg',
            'image_alt' => 'Marina Bay Sands Singapura',
            'kicker' => 'Singapura • 4 Hari 3 Malam',
            'title' => 'Singapore Iconic Discovery Bersama Keluarga',
            'caption' => 'Terbang nyaman bersama Singapore Airlines menjelajahi Marina Bay Sands, Gardens by the Bay, Jewel Changi, dan Sentosa Island.',
            'primary_button_label' => 'Lihat Detail Paket',
            'primary_button_url' => '/tour-detail',
            'secondary_button_label' => 'Semua Paket Tour',
            'secondary_button_url' => '/tours',
        ],
        [
            'asset_file' => 'thailand-hero.jpg',
            'image_alt' => 'Wat Arun Bangkok Thailand',
            'kicker' => 'Thailand • 5 Hari 4 Malam',
            'title' => 'Pesona Budaya Bangkok & Pulau Tropis',
            'caption' => 'Menyusuri tepi Chao Phraya di depan Wat Arun, wisata belanja malam, hingga jernihnya laguna toska Phi Phi Islands.',
            'primary_button_label' => 'Lihat Tour Thailand',
            'primary_button_url' => '/tours?cat=Thailand',
            'secondary_button_label' => 'Gallery Perjalanan',
            'secondary_button_url' => '/gallery',
        ],
        [
            'asset_file' => 'vietnam-hero.jpg',
            'image_alt' => 'Ha Long Bay Vietnam',
            'kicker' => 'Vietnam • 5 Hari 4 Malam',
            'title' => 'Pelayaran Ha Long Bay & Lampion Hoi An',
            'caption' => 'Nikmati pagi berkabut di antara tebing kapur zamrud Ha Long, jembatan tangan Da Nang, dan suasana hangat kota tua Hoi An.',
            'primary_button_label' => 'Lihat Tour Vietnam',
            'primary_button_url' => '/tours?cat=Vietnam',
            'secondary_button_label' => 'Tentang Renas Tour',
            'secondary_button_url' => '/company-profile',
        ],
    ];

    /**
     * Default visual metadata for seeded tour categories displayed in the portal grid.
     *
     * @var array<string, array{name: string, subtitle: string, asset_path: string}>
     */
    public const array CATEGORY_PORTAL_META = [
        'singapore' => [
            'name' => 'Singapore',
            'subtitle' => 'Marina Bay, Jewel & Sentosa',
            'asset_path' => 'assets/images/singapore-jewel.jpg',
        ],
        'thailand' => [
            'name' => 'Thailand',
            'subtitle' => 'Bangkok, Pattaya & Phi Phi',
            'asset_path' => 'assets/images/thailand-island.jpg',
        ],
        'vietnam' => [
            'name' => 'Vietnam',
            'subtitle' => 'Ha Long, Da Nang & Hoi An',
            'asset_path' => 'assets/images/vietnam-hoian.jpg',
        ],
    ];

    /**
     * Default edu-band section seeded from the static Home page.
     *
     * @var array{
     *     title: string,
     *     title_highlight: string,
     *     subtitle: string,
     *     items: list<array{sequence: int, icon: string, title: string, description: string}>
     * }
     */
    public const array DEFAULT_EDU_BAND = [
        'title' => 'Panduan Singkat Sebelum',
        'title_highlight' => 'Berangkat',
        'subtitle' => 'Tiga hal penting agar liburan luar negeri Anda berlangsung santai dan tanpa kendala.',
        'items' => [
            [
                'sequence' => 1,
                'icon' => EduIcon::Passport->value,
                'title' => 'Paspor & Bebas Visa ASEAN',
                'description' => 'Pastikan masa berlaku paspor minimal 6 bulan dari tanggal pulang. Wisatawan Indonesia menikmati bebas visa wisata hingga 30 hari ke Singapura, Thailand, dan Vietnam.',
            ],
            [
                'sequence' => 2,
                'icon' => EduIcon::Sun->value,
                'title' => 'Waktu Terbaik Berkunjung',
                'description' => 'Periode November–Maret menawarkan udara sejuk di Thailand dan Vietnam Utara, sedangkan Singapura nyaman dikunjungi sepanjang tahun dengan atraksi indoor dan outdoor yang lengkap.',
            ],
            [
                'sequence' => 3,
                'icon' => EduIcon::Plane->value,
                'title' => 'Cek Maskapai & Rute Harian',
                'description' => 'Seluruh paket Renas Tour mencantumkan maskapai, lokasi hotel strategis, dan jadwal harian secara transparan sehingga perjalanan keluarga terasa santai tanpa terburu-buru.',
            ],
        ],
    ];

    /**
     * Default testimonies section seeded from the static Home page.
     *
     * @var array{
     *     title: string,
     *     title_highlight: string,
     *     subtitle: string,
     *     items: list<array{sequence: int, quote: string, name: string, initials: string, tour_label: string, avatar_tone: string}>
     * }
     */
    public const array DEFAULT_TESTIMONIES = [
        'title' => 'Cerita Hangat dari',
        'title_highlight' => 'Peserta Tour',
        'subtitle' => 'Pengalaman nyata para pelanggan yang telah menjelajahi Asia Tenggara bersama tim kami.',
        'items' => [
            [
                'sequence' => 1,
                'quote' => 'Itinerary Singapura 4 hari terasa pas sekali untuk orang tua dan anak-anak. Hotel sangat dekat MRT, jadwal santai, dan tour leader sabar mendampingi dari bandara.',
                'name' => 'Dina Rahmawati',
                'initials' => 'DR',
                'tour_label' => 'Singapore Iconic Discovery 4H3M',
                'avatar_tone' => AvatarTone::Azure->value,
            ],
            [
                'sequence' => 2,
                'quote' => 'Pelayaran di Ha Long Bay dan suasana malam penuh lampion di Hoi An sangat memukau. Semua jadwal makan teratur dan sangat sesuai di lidah keluarga kami.',
                'name' => 'Budi Prakoso',
                'initials' => 'BP',
                'tour_label' => 'Hanoi & Ha Long Bay Cruise 5H4M',
                'avatar_tone' => AvatarTone::Gold->value,
            ],
            [
                'sequence' => 3,
                'quote' => 'Company outing ke Bangkok dan Pattaya berjalan sangat lancar. Mulai dari urusan bagasi, bus wisata yang nyaman, hingga waktu belanja semua tertata rapi.',
                'name' => 'Nadia Salsabila',
                'initials' => 'NS',
                'tour_label' => 'Bangkok & Pattaya Golden Heritage',
                'avatar_tone' => AvatarTone::Twilight->value,
            ],
        ],
    ];

    /**
     * Retrieve the Home page configuration record.
     */
    public function getHomePage(): ?Page
    {
        return Page::query()->where('page', PageKey::Home)->first();
    }

    /**
     * Verify whether a stored file path belongs to the currently persisted hero slides.
     */
    public function isManagedHeroImage(string $filePath): bool
    {
        $homePage = $this->getHomePage();
        $content = is_array($homePage?->content) ? $homePage->content : [];
        $heroes = is_array($content['heroes'] ?? null) ? $content['heroes'] : [];

        return in_array($filePath, $this->extractManagedHeroImages($heroes), true);
    }

    /**
     * Seed all default Home page sections idempotently without overwriting existing edits.
     */
    public function seedDefaultHomePage(): Page
    {
        $this->seedDefaultHeroes();
        $this->seedDefaultPortalCategories();
        $this->seedDefaultEduBand();

        return $this->seedDefaultTestimonies();
    }

    /**
     * Ensure default hero images exist and seed the hero slides idempotently.
     */
    public function seedDefaultHeroes(): Page
    {
        $this->ensureDefaultHeroImagesExist();

        return $this->seedSection('heroes', static function (): array {
            $defaultHeroes = [];

            foreach (self::DEFAULT_HEROES as $index => $hero) {
                $defaultHeroes[] = [
                    'sequence' => $index + 1,
                    'image' => self::HERO_STORAGE_DIRECTORY.'/'.$hero['asset_file'],
                    'image_alt' => $hero['image_alt'],
                    'kicker' => $hero['kicker'],
                    'title' => $hero['title'],
                    'caption' => $hero['caption'],
                    'primary_button_label' => $hero['primary_button_label'],
                    'primary_button_url' => $hero['primary_button_url'],
                    'secondary_button_label' => $hero['secondary_button_label'],
                    'secondary_button_url' => $hero['secondary_button_url'],
                ];
            }

            return $defaultHeroes;
        });
    }

    /**
     * Seed the default 3 portal-grid tour category slots idempotently.
     */
    public function seedDefaultPortalCategories(): Page
    {
        return $this->seedSection('portal_categories', function (): array {
            $defaultSlugs = array_keys(self::CATEGORY_PORTAL_META);
            $categoriesBySlug = TourCategory::query()
                ->whereIn('slug', $defaultSlugs)
                ->pluck('id', 'slug');

            $portalCategoryIds = [];

            foreach ($defaultSlugs as $slug) {
                $categoryId = $categoriesBySlug->get($slug);
                $portalCategoryIds[] = $categoryId !== null ? (int) $categoryId : null;
            }

            return $this->normalizePortalCategoryIds($portalCategoryIds);
        });
    }

    /**
     * Seed the default edu-band section idempotently.
     */
    public function seedDefaultEduBand(): Page
    {
        return $this->seedSection('edu_band', static fn (): array => self::DEFAULT_EDU_BAND);
    }

    /**
     * Seed the default testimonies section idempotently.
     */
    public function seedDefaultTestimonies(): Page
    {
        return $this->seedSection('testimonies', static fn (): array => self::DEFAULT_TESTIMONIES);
    }

    /**
     * Build the Filament form state for all Home page sections.
     *
     * @return array{
     *     heroes: list<array{
     *         sequence: int,
     *         image: string,
     *         image_alt: ?string,
     *         kicker: ?string,
     *         title: string,
     *         caption: ?string,
     *         primary_button_label: ?string,
     *         primary_button_url: ?string,
     *         secondary_button_label: ?string,
     *         secondary_button_url: ?string
     *     }>,
     *     portal_items: list<array{slot: int, tour_category_id: ?int}>,
     *     edu_band: array{
     *         title: string,
     *         title_highlight: ?string,
     *         subtitle: ?string,
     *         items: list<array{sequence: int, icon: string, title: string, description: string}>
     *     },
     *     testimonies: array{
     *         title: string,
     *         title_highlight: ?string,
     *         subtitle: ?string,
     *         items: list<array{sequence: int, quote: string, name: string, initials: string, tour_label: ?string, avatar_tone: string}>
     *     }
     * }
     */
    public function getFormState(?Page $homePage = null): array
    {
        $resolvedPage = $homePage ?? $this->getHomePage();
        $content = is_array($resolvedPage?->content) ? $resolvedPage->content : [];

        $heroes = $this->normalizeHeroes(is_array($content['heroes'] ?? null) ? $content['heroes'] : []);
        $portalCategoryIds = $this->normalizePortalCategoryIds(
            is_array($content['portal_categories'] ?? null) ? $content['portal_categories'] : [],
        );

        $portalItems = [];

        for ($slotIndex = 0; $slotIndex < self::PORTAL_SLOT_COUNT; $slotIndex++) {
            $portalItems[] = [
                'slot' => $slotIndex + 1,
                'tour_category_id' => $portalCategoryIds[$slotIndex],
            ];
        }

        $rawEduBand = is_array($content['edu_band'] ?? null) ? $content['edu_band'] : [
            'title' => self::DEFAULT_EDU_BAND['title'],
            'title_highlight' => self::DEFAULT_EDU_BAND['title_highlight'],
            'subtitle' => self::DEFAULT_EDU_BAND['subtitle'],
            'items' => [],
        ];

        $rawTestimonies = is_array($content['testimonies'] ?? null) ? $content['testimonies'] : [
            'title' => self::DEFAULT_TESTIMONIES['title'],
            'title_highlight' => self::DEFAULT_TESTIMONIES['title_highlight'],
            'subtitle' => self::DEFAULT_TESTIMONIES['subtitle'],
            'items' => [],
        ];

        return [
            'heroes' => $heroes,
            'portal_items' => $portalItems,
            'edu_band' => $this->normalizeEduBand($rawEduBand),
            'testimonies' => $this->normalizeTestimonies($rawTestimonies),
        ];
    }

    /**
     * Persist the Home page JSON content atomically.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function updateHome(Page $homePage, array $validatedData): Page
    {
        $hasHeroesKey = array_key_exists('heroes', $validatedData);
        $hasPortalItemsKey = array_key_exists('portal_items', $validatedData);
        $hasEduBandKey = array_key_exists('edu_band', $validatedData);
        $hasTestimoniesKey = array_key_exists('testimonies', $validatedData);

        if (! $hasHeroesKey && ! $hasPortalItemsKey && ! $hasEduBandKey && ! $hasTestimoniesKey) {
            return $homePage;
        }

        $normalizedHeroes = $hasHeroesKey && is_array($validatedData['heroes'])
            ? $this->normalizeHeroes($validatedData['heroes'])
            : [];
        $normalizedPortalCategoryIds = $hasPortalItemsKey && is_array($validatedData['portal_items'])
            ? $this->normalizePortalItems($validatedData['portal_items'])
            : array_fill(0, self::PORTAL_SLOT_COUNT, null);
        $normalizedEduBand = $hasEduBandKey && is_array($validatedData['edu_band'])
            ? $this->normalizeEduBand($validatedData['edu_band'])
            : $this->normalizeEduBand([]);
        $normalizedTestimonies = $hasTestimoniesKey && is_array($validatedData['testimonies'])
            ? $this->normalizeTestimonies($validatedData['testimonies'])
            : $this->normalizeTestimonies([]);

        return DB::transaction(function () use (
            $homePage,
            $hasHeroesKey,
            $hasPortalItemsKey,
            $hasEduBandKey,
            $hasTestimoniesKey,
            $normalizedHeroes,
            $normalizedPortalCategoryIds,
            $normalizedEduBand,
            $normalizedTestimonies,
        ): Page {
            $existingContent = is_array($homePage->content) ? $homePage->content : [];

            $previousHeroImages = $this->extractManagedHeroImages(
                is_array($existingContent['heroes'] ?? null) ? $existingContent['heroes'] : [],
            );

            $updatedContent = $existingContent;

            if ($hasHeroesKey) {
                $updatedContent['heroes'] = $normalizedHeroes;
            }

            if ($hasPortalItemsKey) {
                $updatedContent['portal_categories'] = $normalizedPortalCategoryIds;
            }

            if ($hasEduBandKey) {
                $updatedContent['edu_band'] = $normalizedEduBand;
            }

            if ($hasTestimoniesKey) {
                $updatedContent['testimonies'] = $normalizedTestimonies;
            }

            $homePage->page = PageKey::Home;
            $homePage->content = $updatedContent;
            $homePage->save();

            if ($hasHeroesKey) {
                $currentHeroImages = $this->extractManagedHeroImages($normalizedHeroes);
                $orphanedImages = array_values(array_diff($previousHeroImages, $currentHeroImages));

                if ($orphanedImages !== []) {
                    DB::afterCommit(static function () use ($orphanedImages): void {
                        Storage::disk('public')->delete($orphanedImages);
                    });
                }
            }

            return $homePage->refresh();
        });
    }

    /**
     * Build the ordered hero slides for the visitor Home page.
     *
     * @return list<array{
     *     image_url: string,
     *     image_alt: string,
     *     kicker: ?string,
     *     title: string,
     *     caption: ?string,
     *     primary_button_label: ?string,
     *     primary_button_url: ?string,
     *     secondary_button_label: ?string,
     *     secondary_button_url: ?string
     * }>
     */
    public function getVisitorHeroes(?Page $homePage): array
    {
        $content = is_array($homePage?->content) ? $homePage->content : [];

        if ($homePage === null || ! array_key_exists('heroes', $content)) {
            return array_map(static fn (array $hero): array => [
                'image_url' => asset('assets/images/'.$hero['asset_file']),
                'image_alt' => $hero['image_alt'],
                'kicker' => $hero['kicker'],
                'title' => $hero['title'],
                'caption' => $hero['caption'],
                'primary_button_label' => $hero['primary_button_label'],
                'primary_button_url' => SafeLinkUrl::sanitize($hero['primary_button_url']),
                'secondary_button_label' => $hero['secondary_button_label'],
                'secondary_button_url' => SafeLinkUrl::sanitize($hero['secondary_button_url']),
            ], self::DEFAULT_HEROES);
        }

        $heroes = $this->normalizeHeroes(is_array($content['heroes'] ?? null) ? $content['heroes'] : []);

        $resolvedHeroes = [];

        foreach ($heroes as $hero) {
            $primaryUrl = SafeLinkUrl::sanitize($hero['primary_button_url']);
            $primaryLabel = $primaryUrl !== null ? $hero['primary_button_label'] : null;

            $secondaryUrl = SafeLinkUrl::sanitize($hero['secondary_button_url']);
            $secondaryLabel = $secondaryUrl !== null ? $hero['secondary_button_label'] : null;

            $resolvedHeroes[] = [
                'image_url' => $this->resolveHeroImageUrl($hero['image']),
                'image_alt' => $hero['image_alt'] ?? $hero['title'],
                'kicker' => $hero['kicker'],
                'title' => $hero['title'],
                'caption' => $hero['caption'],
                'primary_button_label' => $primaryLabel,
                'primary_button_url' => $primaryLabel !== null ? $primaryUrl : null,
                'secondary_button_label' => $secondaryLabel,
                'secondary_button_url' => $secondaryLabel !== null ? $secondaryUrl : null,
            ];
        }

        return $resolvedHeroes;
    }

    /**
     * Build exactly 3 portal-grid items for the visitor Home page, filling empty slots with static CTAs.
     *
     * @return list<array{
     *     type: 'category'|'cta',
     *     title: string,
     *     subtitle: string,
     *     image_url: ?string,
     *     image_alt: string,
     *     href: string,
     *     external: bool,
     *     variant: 'default'|'azure'|'gold',
     *     icon: 'map'|'compass'|'whatsapp'|'gallery'
     * }>
     */
    public function getVisitorPortalItems(?Page $homePage, string $homeWhatsappUrl): array
    {
        $content = is_array($homePage?->content) ? $homePage->content : [];

        if ($homePage === null || ! array_key_exists('portal_categories', $content)) {
            $defaultItems = [];

            foreach (self::CATEGORY_PORTAL_META as $meta) {
                $defaultItems[] = [
                    'type' => 'category',
                    'title' => $meta['name'],
                    'subtitle' => $meta['subtitle'],
                    'image_url' => asset($meta['asset_path']),
                    'image_alt' => 'Tour '.$meta['name'],
                    'href' => route('visitor.tours', ['cat' => $meta['name']]),
                    'external' => false,
                    'variant' => 'default',
                    'icon' => 'map',
                ];
            }

            return $defaultItems;
        }

        $portalCategoryIds = $this->normalizePortalCategoryIds(
            is_array($content['portal_categories'] ?? null) ? $content['portal_categories'] : [],
        );

        $selectedIds = array_values(array_unique(array_filter(
            $portalCategoryIds,
            static fn (?int $categoryId): bool => $categoryId !== null,
        )));

        $categoriesById = $selectedIds === []
            ? collect()
            : TourCategory::query()->whereIn('id', $selectedIds)->get()->keyBy('id');

        $items = [];
        $usedCategoryIds = [];

        foreach ($portalCategoryIds as $categoryId) {
            if ($categoryId === null || isset($usedCategoryIds[$categoryId])) {
                continue;
            }

            /** @var ?TourCategory $category */
            $category = $categoriesById->get($categoryId);

            if ($category === null) {
                continue;
            }

            $usedCategoryIds[$categoryId] = true;
            $meta = self::CATEGORY_PORTAL_META[$category->slug] ?? null;

            $items[] = [
                'type' => 'category',
                'title' => $category->name,
                'subtitle' => $meta['subtitle'] ?? 'Jelajahi paket tour '.$category->name,
                'image_url' => $meta !== null ? asset($meta['asset_path']) : null,
                'image_alt' => 'Tour '.$category->name,
                'href' => route('visitor.tours', ['cat' => $category->name]),
                'external' => false,
                'variant' => 'default',
                'icon' => 'map',
            ];
        }

        $staticCtas = $this->buildStaticPortalCtas($homeWhatsappUrl);
        $ctaIndex = 0;

        while (count($items) < self::PORTAL_SLOT_COUNT && isset($staticCtas[$ctaIndex])) {
            $items[] = $staticCtas[$ctaIndex];
            $ctaIndex++;
        }

        return $items;
    }

    /**
     * Build the edu-band section data for the visitor Home page.
     *
     * @return array{
     *     title: string,
     *     title_highlight: ?string,
     *     subtitle: ?string,
     *     items: list<array{sequence: int, icon: string, title: string, description: string}>
     * }
     */
    public function getVisitorEduBand(?Page $homePage): array
    {
        $content = is_array($homePage?->content) ? $homePage->content : [];

        if ($homePage === null || ! array_key_exists('edu_band', $content) || ! is_array($content['edu_band'])) {
            return self::DEFAULT_EDU_BAND;
        }

        return $this->normalizeEduBand($content['edu_band']);
    }

    /**
     * Build the testimonies section data for the visitor Home page.
     *
     * @return array{
     *     title: string,
     *     title_highlight: ?string,
     *     subtitle: ?string,
     *     items: list<array{sequence: int, quote: string, name: string, initials: string, tour_label: ?string, avatar_tone: string}>
     * }
     */
    public function getVisitorTestimonies(?Page $homePage): array
    {
        $content = is_array($homePage?->content) ? $homePage->content : [];

        if ($homePage === null || ! array_key_exists('testimonies', $content) || ! is_array($content['testimonies'])) {
            return self::DEFAULT_TESTIMONIES;
        }

        return $this->normalizeTestimonies($content['testimonies']);
    }

    /**
     * Copy bundled default hero images into the public storage disk when missing.
     */
    public function ensureDefaultHeroImagesExist(): void
    {
        $publicDisk = Storage::disk('public');

        foreach (self::DEFAULT_HEROES as $hero) {
            $targetPath = self::HERO_STORAGE_DIRECTORY.'/'.$hero['asset_file'];

            if ($publicDisk->exists($targetPath)) {
                continue;
            }

            $sourcePath = public_path('assets/images/'.$hero['asset_file']);

            if (File::exists($sourcePath)) {
                $publicDisk->put($targetPath, File::get($sourcePath));
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $rawHeroes
     * @return list<array{
     *     sequence: int,
     *     image: string,
     *     image_alt: ?string,
     *     kicker: ?string,
     *     title: string,
     *     caption: ?string,
     *     primary_button_label: ?string,
     *     primary_button_url: ?string,
     *     secondary_button_label: ?string,
     *     secondary_button_url: ?string
     * }>
     */
    private function normalizeHeroes(array $rawHeroes): array
    {
        $normalizedHeroes = [];

        foreach (array_values($rawHeroes) as $hero) {
            if (! is_array($hero)) {
                continue;
            }

            $rawImage = $hero['image'] ?? null;

            if (is_array($rawImage)) {
                $rawImage = reset($rawImage);
            }

            $image = is_string($rawImage) ? trim($rawImage) : '';
            $title = is_string($hero['title'] ?? null) ? trim($hero['title']) : '';

            if ($image === '' || $title === '') {
                continue;
            }

            $normalizedHeroes[] = [
                'sequence' => count($normalizedHeroes) + 1,
                'image' => $image,
                'image_alt' => $this->normalizeNullableString($hero['image_alt'] ?? null),
                'kicker' => $this->normalizeNullableString($hero['kicker'] ?? null),
                'title' => $title,
                'caption' => $this->normalizeNullableString($hero['caption'] ?? null),
                'primary_button_label' => $this->normalizeNullableString($hero['primary_button_label'] ?? null),
                'primary_button_url' => $this->normalizeNullableString($hero['primary_button_url'] ?? null),
                'secondary_button_label' => $this->normalizeNullableString($hero['secondary_button_label'] ?? null),
                'secondary_button_url' => $this->normalizeNullableString($hero['secondary_button_url'] ?? null),
            ];
        }

        return $normalizedHeroes;
    }

    /**
     * @param  array<int|string, mixed>  $rawPortalItems
     * @return list<?int>
     */
    private function normalizePortalItems(array $rawPortalItems): array
    {
        $categoryIds = [];

        foreach (array_values($rawPortalItems) as $item) {
            if (! is_array($item)) {
                $categoryIds[] = null;

                continue;
            }

            $rawCategoryId = $item['tour_category_id'] ?? null;
            $categoryIds[] = is_numeric($rawCategoryId) && (int) $rawCategoryId > 0
                ? (int) $rawCategoryId
                : null;
        }

        return $this->normalizePortalCategoryIds($categoryIds);
    }

    /**
     * @param  array<int|string, mixed>  $rawCategoryIds
     * @return list<?int>
     */
    private function normalizePortalCategoryIds(array $rawCategoryIds): array
    {
        $normalized = [];

        foreach (array_values($rawCategoryIds) as $rawCategoryId) {
            $normalized[] = is_numeric($rawCategoryId) && (int) $rawCategoryId > 0
                ? (int) $rawCategoryId
                : null;

            if (count($normalized) === self::PORTAL_SLOT_COUNT) {
                break;
            }
        }

        while (count($normalized) < self::PORTAL_SLOT_COUNT) {
            $normalized[] = null;
        }

        return $normalized;
    }

    /**
     * @param  array<int|string, mixed>  $heroes
     * @return list<string>
     */
    private function extractManagedHeroImages(array $heroes): array
    {
        $images = [];
        $managedPrefix = self::HERO_STORAGE_DIRECTORY.'/';

        foreach ($heroes as $hero) {
            if (! is_array($hero) || ! is_string($hero['image'] ?? null)) {
                continue;
            }

            $imagePath = trim($hero['image']);

            if (str_starts_with($imagePath, $managedPrefix) && ! str_contains($imagePath, '..')) {
                $images[] = $imagePath;
            }
        }

        return array_values(array_unique($images));
    }

    private function resolveHeroImageUrl(string $imagePath): string
    {
        if (str_starts_with($imagePath, 'assets/')) {
            return asset($imagePath);
        }

        return Storage::disk('public')->url($imagePath);
    }

    /**
     * @return list<array{
     *     type: 'cta',
     *     title: string,
     *     subtitle: string,
     *     image_url: null,
     *     image_alt: string,
     *     href: string,
     *     external: bool,
     *     variant: 'azure'|'gold',
     *     icon: 'compass'|'whatsapp'|'gallery'
     * }>
     */
    private function buildStaticPortalCtas(string $homeWhatsappUrl): array
    {
        return [
            [
                'type' => 'cta',
                'title' => 'Semua Paket Tour',
                'subtitle' => 'Jelajahi jadwal & destinasi pilihan',
                'image_url' => null,
                'image_alt' => 'Semua Paket Tour',
                'href' => route('visitor.tours'),
                'external' => false,
                'variant' => 'azure',
                'icon' => 'compass',
            ],
            [
                'type' => 'cta',
                'title' => 'Konsultasi WhatsApp',
                'subtitle' => 'Tanya rute & custom trip ke tim kami',
                'image_url' => null,
                'image_alt' => 'Konsultasi WhatsApp Renas Tour',
                'href' => $homeWhatsappUrl,
                'external' => true,
                'variant' => 'gold',
                'icon' => 'whatsapp',
            ],
            [
                'type' => 'cta',
                'title' => 'Gallery Perjalanan',
                'subtitle' => 'Lihat momen seru peserta Renas Tour',
                'image_url' => null,
                'image_alt' => 'Gallery Perjalanan Renas Tour',
                'href' => route('visitor.gallery'),
                'external' => false,
                'variant' => 'azure',
                'icon' => 'gallery',
            ],
        ];
    }

    /**
     * @param  callable(): mixed  $buildDefaultValue
     */
    private function seedSection(string $sectionKey, callable $buildDefaultValue): Page
    {
        $homePage = Page::query()->firstOrNew(['page' => PageKey::Home]);
        $content = is_array($homePage->content) ? $homePage->content : [];

        if ($homePage->exists && array_key_exists($sectionKey, $content)) {
            return $homePage;
        }

        $content[$sectionKey] = $buildDefaultValue();
        $homePage->content = $content;
        $homePage->save();

        return $homePage;
    }

    /**
     * @param  array<string, mixed>  $rawEduBand
     * @return array{
     *     title: string,
     *     title_highlight: ?string,
     *     subtitle: ?string,
     *     items: list<array{sequence: int, icon: string, title: string, description: string}>
     * }
     */
    private function normalizeEduBand(array $rawEduBand): array
    {
        $title = $this->normalizeNullableString($rawEduBand['title'] ?? null) ?? self::DEFAULT_EDU_BAND['title'];
        $titleHighlight = $this->normalizeNullableString($rawEduBand['title_highlight'] ?? null);
        $subtitle = $this->normalizeNullableString($rawEduBand['subtitle'] ?? null);
        $rawItems = is_array($rawEduBand['items'] ?? null) ? $rawEduBand['items'] : [];

        $items = [];

        foreach (array_values($rawItems) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $itemTitle = $this->normalizeNullableString($item['title'] ?? null);
            $itemDescription = $this->normalizeNullableString($item['description'] ?? null);

            if ($itemTitle === null || $itemDescription === null) {
                continue;
            }

            $rawIcon = $item['icon'] ?? null;
            $iconValue = $rawIcon instanceof EduIcon
                ? $rawIcon->value
                : (is_string($rawIcon) && EduIcon::tryFrom($rawIcon) !== null ? $rawIcon : EduIcon::Passport->value);

            $items[] = [
                'sequence' => count($items) + 1,
                'icon' => $iconValue,
                'title' => $itemTitle,
                'description' => $itemDescription,
            ];
        }

        return [
            'title' => $title,
            'title_highlight' => $titleHighlight,
            'subtitle' => $subtitle,
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawTestimonies
     * @return array{
     *     title: string,
     *     title_highlight: ?string,
     *     subtitle: ?string,
     *     items: list<array{sequence: int, quote: string, name: string, initials: string, tour_label: ?string, avatar_tone: string}>
     * }
     */
    private function normalizeTestimonies(array $rawTestimonies): array
    {
        $title = $this->normalizeNullableString($rawTestimonies['title'] ?? null) ?? self::DEFAULT_TESTIMONIES['title'];
        $titleHighlight = $this->normalizeNullableString($rawTestimonies['title_highlight'] ?? null);
        $subtitle = $this->normalizeNullableString($rawTestimonies['subtitle'] ?? null);
        $rawItems = is_array($rawTestimonies['items'] ?? null) ? $rawTestimonies['items'] : [];

        $items = [];

        foreach (array_values($rawItems) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = $this->normalizeNullableString($item['name'] ?? null);
            $quote = $this->normalizeNullableString($item['quote'] ?? null);

            if ($name === null || $quote === null) {
                continue;
            }

            $customInitials = $this->normalizeNullableString($item['initials'] ?? null);
            $initials = $customInitials !== null
                ? Str::upper(Str::substr($customInitials, 0, 4))
                : $this->generateInitials($name);

            $rawTone = $item['avatar_tone'] ?? null;
            $toneValue = $rawTone instanceof AvatarTone
                ? $rawTone->value
                : (is_string($rawTone) && AvatarTone::tryFrom($rawTone) !== null ? $rawTone : AvatarTone::Azure->value);

            $items[] = [
                'sequence' => count($items) + 1,
                'quote' => $quote,
                'name' => $name,
                'initials' => $initials,
                'tour_label' => $this->normalizeNullableString($item['tour_label'] ?? null),
                'avatar_tone' => $toneValue,
            ];
        }

        return [
            'title' => $title,
            'title_highlight' => $titleHighlight,
            'subtitle' => $subtitle,
            'items' => $items,
        ];
    }

    private function generateInitials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);

        if (! is_array($words) || $words === []) {
            return 'RT';
        }

        $firstLetters = array_map(
            static fn (string $word): string => Str::upper(Str::substr($word, 0, 1)),
            array_slice($words, 0, 2),
        );

        return implode('', $firstLetters);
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
