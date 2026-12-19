<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourVariant;
use Database\Seeders\TourSeeder;
use Database\Seeders\TourVariantSeeder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RalphJSmit\Laravel\SEO\Support\SEOData;

class VisitorTourService
{
    public function __construct(
        private readonly TourPhotoService $tourPhotoService,
    ) {}

    public const int PER_PAGE = 6;

    private const int PRICE_STEP = 250000;

    /**
     * @var array<int, string>
     */
    private const array SHORT_MONTHS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * @var array<int, string>
     */
    private const array FULL_MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Curated gallery assets per seeded tour slug.
     *
     * @var array<string, list<string>>
     */
    private const array TOUR_SLUG_IMAGES = [
        'singapore-iconic-discovery-4h3m' => [
            'assets/images/singapore-hero.jpg',
            'assets/images/singapore-jewel.jpg',
            'assets/images/travelers-group.jpg',
            'assets/images/thailand-island.jpg',
        ],
        'bangkok-pattaya-golden-heritage-5h4m' => [
            'assets/images/thailand-hero.jpg',
            'assets/images/thailand-island.jpg',
            'assets/images/travelers-group.jpg',
        ],
        'hanoi-ha-long-bay-cruise-5h4m' => [
            'assets/images/vietnam-hero.jpg',
            'assets/images/vietnam-hoian.jpg',
            'assets/images/vietnam-danang.jpg',
            'assets/images/travelers-group.jpg',
        ],
        'da-nang-golden-bridge-hoi-an-4h3m' => [
            'assets/images/vietnam-danang.jpg',
            'assets/images/vietnam-hoian.jpg',
            'assets/images/vietnam-hero.jpg',
            'assets/images/travelers-group.jpg',
        ],
        'phuket-phi-phi-island-escape-4h3m' => [
            'assets/images/thailand-island.jpg',
            'assets/images/thailand-hero.jpg',
            'assets/images/travelers-group.jpg',
        ],
        'singapore-jewel-sentosa-express-3h2m' => [
            'assets/images/singapore-jewel.jpg',
            'assets/images/singapore-hero.jpg',
            'assets/images/travelers-group.jpg',
        ],
    ];

    /**
     * Fallback gallery assets per category slug.
     *
     * @var array<string, list<string>>
     */
    private const array CATEGORY_SLUG_IMAGES = [
        'singapore' => [
            'assets/images/singapore-hero.jpg',
            'assets/images/singapore-jewel.jpg',
            'assets/images/travelers-group.jpg',
        ],
        'thailand' => [
            'assets/images/thailand-hero.jpg',
            'assets/images/thailand-island.jpg',
            'assets/images/travelers-group.jpg',
        ],
        'vietnam' => [
            'assets/images/vietnam-hero.jpg',
            'assets/images/vietnam-danang.jpg',
            'assets/images/vietnam-hoian.jpg',
            'assets/images/travelers-group.jpg',
        ],
    ];

    /**
     * Generic gallery assets for newly created tour categories.
     *
     * @var list<string>
     */
    private const array DEFAULT_FALLBACK_IMAGES = [
        'assets/images/travelers-group.jpg',
        'assets/images/singapore-hero.jpg',
        'assets/images/thailand-island.jpg',
        'assets/images/vietnam-hoian.jpg',
    ];

    /**
     * Default itinerary items used only for the empty-database fallback preview.
     *
     * @var list<array{day: int, title: string, description: string}>
     */
    private const array DEFAULT_FALLBACK_ITINERARIES = [
        [
            'day' => 1,
            'title' => 'Jakarta – Singapore Changi Airport – Jewel Changi – Check-in Hotel',
            'description' => 'Peserta berkumpul di Bandara Soekarno-Hatta untuk penerbangan menuju Singapura. Setibanya di Changi Airport, Anda akan mengunjungi air terjun indoor Rain Vortex di Jewel Changi dan bersantap siang, lalu menuju hotel di pusat kota untuk check-in dan beristirahat.',
        ],
        [
            'day' => 2,
            'title' => 'Merlion Park – Gardens by the Bay – Marina Bay Sands',
            'description' => 'Setelah sarapan, rombongan menuju Merlion Park untuk berfoto dengan latar Marina Bay. Dilanjutkan menjelajahi Flower Dome dan Cloud Forest di Gardens by the Bay, santap siang menu lokal pilihan, serta menikmati panorama malam di kawasan Marina Bay Sands.',
        ],
        [
            'day' => 3,
            'title' => 'Sentosa Island – Universal Studios Singapore – Orchard Road',
            'description' => 'Hari penuh keseruan di Sentosa Island! Peserta menikmati beragam wahana di Universal Studios Singapore dan berjalan santai di pantai Siloso. Sore harinya kembali ke pusat kota untuk waktu bebas berbelanja di sepanjang Orchard Road.',
        ],
        [
            'day' => 4,
            'title' => 'Haji Lane – Bugis Street – Changi Airport – Jakarta',
            'description' => 'Setelah sarapan dan check-out hotel, rombongan mengunjungi kawasan artistik Haji Lane serta berbelanja oleh-oleh khas Singapura di Bugis Street. Siang hari diantar menuju Changi Airport untuk penerbangan kembali ke Jakarta.',
        ],
    ];

    /**
     * Build the dynamic catalog payload and filter metadata for the visitor /tours page.
     *
     * @param  array{q?: ?string, cat?: ?string, month?: ?string, page?: ?int}  $filters
     * @return array{
     *     banner_subtitle: string,
     *     categories: list<array{id: int, name: string, slug: string}>,
     *     months: list<array{value: string, label: string}>,
     *     durations: list<array{days: int, label: string}>,
     *     price_range: array{min: int, max: int, step: int},
     *     initial_filters: array{q: string, cat: string, month: string},
     *     tours: list<array<string, mixed>>,
     *     initial_tours: list<array<string, mixed>>,
     *     pagination: array{
     *         per_page: int,
     *         current_page: int,
     *         last_page: int,
     *         total: int,
     *         from: int,
     *         to: int,
     *         pages: list<int|string>
     *     },
     *     selected_category: ?TourCategory
     * }
     */
    public function getCatalogData(array $filters = []): array
    {
        $categories = TourCategory::query()
            ->with(['seo', 'media'])
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $activeTours = Tour::query()
            ->active()
            ->with([
                'category:id,name,slug',
                'photos.media',
                'variants' => static function (HasMany $query): void {
                    $query->where('is_active', true)->orderBy('date_from')->orderBy('id');
                },
            ])
            ->withCount('variants')
            ->orderBy('id')
            ->get();

        $tourItems = [];
        $monthMap = [];
        $durationMap = [];
        $positivePrices = [];

        foreach ($activeTours as $tour) {
            $departures = $this->buildDepartures($tour);
            $tourItem = $this->formatCatalogItem($tour, $departures);
            $tourItems[] = $tourItem;

            foreach ($tourItem['months'] as $monthKey) {
                $monthMap[$monthKey] = $this->formatMonthYearLabel($monthKey);
            }

            foreach ($tourItem['duration_options'] as $durationOption) {
                $durationMap[$durationOption['days']] = $durationOption['label'];
            }

            if ($tourItem['price'] !== null && $tourItem['price'] > 0) {
                $positivePrices[] = (int) round((float) $tourItem['price']);
            }
        }

        ksort($monthMap);
        ksort($durationMap);

        $categoryPayload = $categories
            ->map(static fn (TourCategory $category): array => [
                'id' => (int) $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])
            ->values()
            ->all();

        $monthOptions = [];
        foreach ($monthMap as $monthKey => $monthLabel) {
            $monthOptions[] = [
                'value' => $monthKey,
                'label' => $monthLabel,
            ];
        }

        $durationOptions = [];
        foreach ($durationMap as $dayCount => $durationLabel) {
            $durationOptions[] = [
                'days' => (int) $dayCount,
                'label' => $durationLabel,
            ];
        }

        $priceRange = $this->computePriceRange($positivePrices);
        $initialFilters = $this->resolveInitialFilters($filters, $categoryPayload, array_keys($monthMap));
        $filteredTours = $this->filterCatalogItems($tourItems, $initialFilters);
        $totalFiltered = count($filteredTours);
        $perPage = self::PER_PAGE;
        $lastPage = max(1, (int) ceil($totalFiltered / $perPage));
        $currentPage = min(max(1, (int) ($filters['page'] ?? 1)), $lastPage);
        $offset = ($currentPage - 1) * $perPage;
        $initialTours = array_slice($filteredTours, $offset, $perPage);
        $selectedCategory = $initialFilters['cat'] !== 'All'
            ? $categories->firstWhere('slug', $initialFilters['cat'])
            : null;

        return [
            'banner_subtitle' => $this->buildBannerSubtitle($categoryPayload),
            'categories' => $categoryPayload,
            'months' => $monthOptions,
            'durations' => $durationOptions,
            'price_range' => $priceRange,
            'initial_filters' => $initialFilters,
            'tours' => $tourItems,
            'initial_tours' => $initialTours,
            'pagination' => [
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'total' => $totalFiltered,
                'from' => $totalFiltered > 0 ? $offset + 1 : 0,
                'to' => $totalFiltered > 0 ? min($offset + $perPage, $totalFiltered) : 0,
                'pages' => $this->buildPaginationItems($currentPage, $lastPage),
            ],
            'selected_category' => $selectedCategory,
        ];
    }

    /**
     * Build SEO metadata for the general /tours catalog page when no category is selected.
     *
     * @param  array{banner_subtitle: string}  $catalog
     */
    public function buildCatalogSeoData(array $catalog): SEOData
    {
        $catalogUrl = route('visitor.tours');

        return new SEOData(
            title: 'Daftar Paket Tour',
            description: $catalog['banner_subtitle'],
            author: SeoService::DEFAULT_AUTHOR,
            image: (string) config('seo.image.fallback', 'assets/images/singapore-hero.jpg'),
            url: $catalogUrl,
            canonical_url: $catalogUrl,
        );
    }

    /**
     * Resolve tour detail view payload together with its laravel-seo source (Model or fallback SEOData).
     *
     * @return ?array{
     *     detail: array<string, mixed>,
     *     seo_model: ?Tour,
     *     seo_data: ?SEOData
     * }
     */
    public function getDetailPageData(?string $tourSlug = null, bool $allowFallback = false): ?array
    {
        $trimmedSlug = $tourSlug !== null ? trim($tourSlug) : '';

        $query = Tour::query()
            ->active()
            ->with([
                'category:id,name,slug',
                'seo',
                'photos.media',
                'variants' => static function (HasMany $variantQuery): void {
                    $variantQuery->where('is_active', true)->orderBy('date_from')->orderBy('id');
                },
            ])
            ->withCount('variants');

        $tour = $trimmedSlug !== ''
            ? $query->where('slug', $trimmedSlug)->first()
            : $query->orderBy('id')->first();

        if ($tour !== null) {
            return [
                'detail' => $this->formatDetailPayload($tour),
                'seo_model' => $tour,
                'seo_data' => null,
            ];
        }

        if (! $allowFallback || $trimmedSlug !== '') {
            return null;
        }

        $fallbackDetail = $this->buildDefaultFallbackDetail();

        return [
            'detail' => $fallbackDetail,
            'seo_model' => null,
            'seo_data' => new SEOData(
                title: (string) $fallbackDetail['name'],
                description: Str::limit((string) ($fallbackDetail['description'] ?? ''), 160),
                author: SeoService::DEFAULT_AUTHOR,
                image: 'assets/images/singapore-hero.jpg',
                url: route('visitor.tour-detail'),
                canonical_url: route('visitor.tour-detail'),
            ),
        ];
    }

    /**
     * Resolve an active tour's detail payload by slug, or null when missing/inactive.
     *
     * @return ?array<string, mixed>
     */
    public function getDetailBySlug(string $tourSlug): ?array
    {
        return $this->getDetailPageData($tourSlug, allowFallback: false)['detail'] ?? null;
    }

    /**
     * Resolve the default /tour-detail payload (first active tour in DB, or static fallback when DB is empty).
     *
     * @return ?array<string, mixed>
     */
    public function getDefaultDetail(?string $requestedSlug = null): ?array
    {
        return $this->getDetailPageData(
            $requestedSlug,
            allowFallback: $requestedSlug === null || trim($requestedSlug) === '',
        )['detail'] ?? null;
    }

    /**
     * @return list<array{
     *     id: ?int,
     *     code: string,
     *     date_from: ?string,
     *     date_to: ?string,
     *     month_key: ?string,
     *     date_label: string,
     *     date_short_label: string,
     *     day: ?int,
     *     night: ?int,
     *     duration_label: string,
     *     price_adult: float,
     *     price_child: float,
     *     quota: ?int,
     *     quota_label: string
     * }>
     */
    private function buildDepartures(Tour $tour): array
    {
        if ($this->tourHasDefinedVariants($tour)) {
            $departures = [];

            foreach ($tour->variants as $variant) {
                $departures[] = $this->formatVariantDeparture($variant);
            }

            return $departures;
        }

        if ($tour->price_adult === null && $tour->date_from === null) {
            return [];
        }

        $dateFrom = $tour->date_from;
        $dateTo = $tour->date_to;
        $priceAdult = (float) ($tour->price_adult ?? 0);
        $priceChild = (float) ($tour->price_child ?? $priceAdult);

        return [[
            'id' => null,
            'code' => $tour->code,
            'date_from' => $dateFrom?->toDateString(),
            'date_to' => $dateTo?->toDateString(),
            'month_key' => $dateFrom?->format('Y-m'),
            'date_label' => $this->formatDateRange($dateFrom, $dateTo, false) ?? 'Jadwal Fleksibel',
            'date_short_label' => $this->formatDateRange($dateFrom, $dateTo, true) ?? 'Jadwal Fleksibel',
            'day' => $tour->day,
            'night' => $tour->night,
            'duration_label' => $this->formatDurationLabel($tour->day, $tour->night) ?? '-',
            'price_adult' => $priceAdult,
            'price_child' => $priceChild,
            'quota' => null,
            'quota_label' => 'Tersedia',
        ]];
    }

    private function tourHasDefinedVariants(Tour $tour): bool
    {
        if ($tour->relationLoaded('variants') && $tour->variants->isNotEmpty()) {
            return true;
        }

        if (array_key_exists('variants_count', $tour->getAttributes())) {
            return (int) $tour->getAttribute('variants_count') > 0;
        }

        return $tour->variants()->exists();
    }

    /**
     * @return array{
     *     id: int,
     *     code: string,
     *     date_from: string,
     *     date_to: string,
     *     month_key: string,
     *     date_label: string,
     *     date_short_label: string,
     *     day: int,
     *     night: int,
     *     duration_label: string,
     *     price_adult: float,
     *     price_child: float,
     *     quota: ?int,
     *     quota_label: string
     * }
     */
    private function formatVariantDeparture(TourVariant $variant): array
    {
        return [
            'id' => (int) $variant->id,
            'code' => $variant->code,
            'date_from' => $variant->date_from->toDateString(),
            'date_to' => $variant->date_to->toDateString(),
            'month_key' => $variant->date_from->format('Y-m'),
            'date_label' => $this->formatDateRange($variant->date_from, $variant->date_to, false) ?? $variant->date_from->toDateString(),
            'date_short_label' => $this->formatDateRange($variant->date_from, $variant->date_to, true) ?? $variant->date_from->toDateString(),
            'day' => (int) $variant->day,
            'night' => (int) $variant->night,
            'duration_label' => $this->formatDurationLabel($variant->day, $variant->night) ?? '-',
            'price_adult' => (float) $variant->price_adult,
            'price_child' => (float) $variant->price_child,
            'quota' => $variant->quota,
            'quota_label' => $variant->quota !== null ? "Sisa {$variant->quota} kursi" : 'Tersedia',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $departures
     * @return array<string, mixed>
     */
    private function formatCatalogItem(Tour $tour, array $departures): array
    {
        $categoryName = $tour->category?->name ?? 'Destinasi';
        $categorySlug = $tour->category?->slug ?? 'tour';
        $images = $this->resolveTourImages($tour, $categorySlug);

        $prices = array_values(array_filter(
            array_map(static fn (array $departure): float => (float) $departure['price_adult'], $departures),
            static fn (float $amount): bool => $amount > 0,
        ));

        $lowestPrice = $prices !== []
            ? min($prices)
            : ($tour->price_adult !== null ? (float) $tour->price_adult : null);

        $months = [];
        $durationOptions = [];
        $earliestDateFrom = null;

        foreach ($departures as $departure) {
            if (is_string($departure['month_key']) && $departure['month_key'] !== '') {
                $months[] = $departure['month_key'];
            }

            if (is_int($departure['day']) && $departure['day'] > 0) {
                $durationOptions[$departure['day']] = [
                    'days' => $departure['day'],
                    'label' => $this->formatDurationLabel($departure['day'], is_int($departure['night']) ? $departure['night'] : max(0, $departure['day'] - 1)) ?? "{$departure['day']} Hari",
                ];
            }

            if (is_string($departure['date_from']) && ($earliestDateFrom === null || $departure['date_from'] < $earliestDateFrom)) {
                $earliestDateFrom = $departure['date_from'];
            }
        }

        if ($months === [] && $tour->date_from !== null) {
            $months[] = $tour->date_from->format('Y-m');
            $earliestDateFrom ??= $tour->date_from->toDateString();
        }

        if ($durationOptions === [] && $tour->day !== null && $tour->day > 0) {
            $durationOptions[$tour->day] = [
                'days' => (int) $tour->day,
                'label' => $this->formatDurationLabel($tour->day, $tour->night) ?? "{$tour->day} Hari",
            ];
        }

        $months = array_values(array_unique($months));
        sort($months);
        ksort($durationOptions);

        $primaryDurationLabel = $this->formatDurationLabel($tour->day, $tour->night);
        if ($primaryDurationLabel === null && $durationOptions !== []) {
            $firstDuration = reset($durationOptions);
            $primaryDurationLabel = $firstDuration['label'];
        }

        $nextDateLabel = $earliestDateFrom !== null
            ? $this->formatSingleDate(Carbon::parse($earliestDateFrom), true)
            : 'Jadwal Fleksibel';

        $routeLabel = "{$tour->place_from} → {$tour->place_to}";
        $shortDesc = $tour->description !== null && trim($tour->description) !== ''
            ? Str::limit(trim($tour->description), 155)
            : "Paket perjalanan dari {$tour->place_from} menuju {$tour->place_to}.";

        return [
            'id' => (int) $tour->id,
            'code' => $tour->code,
            'slug' => $tour->slug,
            'title' => $tour->name,
            'category' => $categoryName,
            'category_slug' => $categorySlug,
            'route' => $routeLabel,
            'place_from' => $tour->place_from,
            'place_to' => $tour->place_to,
            'short_desc' => $shortDesc,
            'duration_days' => array_keys($durationOptions),
            'duration_options' => array_values($durationOptions),
            'duration_label' => $primaryDurationLabel ?? 'Fleksibel',
            'months' => $months,
            'next_date' => $nextDateLabel,
            'price' => $lowestPrice,
            'price_formatted' => $lowestPrice !== null ? $this->formatIdr($lowestPrice) : 'Hubungi Kami',
            'image' => $images[0]['url'],
            'image_alt' => $images[0]['alt'],
            'detail_url' => route('visitor.tour-detail.show', ['tourSlug' => $tour->slug]),
            'departures_count' => count($departures),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDetailPayload(Tour $tour): array
    {
        $categoryName = $tour->category?->name ?? 'Destinasi';
        $categorySlug = $tour->category?->slug ?? 'tour';
        $images = $this->resolveTourImages($tour, $categorySlug);
        $departures = $this->buildDepartures($tour);
        $itineraries = $this->loadItinerariesForTour($tour);

        $primaryDeparture = $departures[0] ?? null;
        $priceAdult = $primaryDeparture !== null
            ? (float) $primaryDeparture['price_adult']
            : ($tour->price_adult !== null ? (float) $tour->price_adult : null);
        $priceChild = $primaryDeparture !== null
            ? (float) $primaryDeparture['price_child']
            : ($tour->price_child !== null ? (float) $tour->price_child : null);

        $durationLabel = $primaryDeparture['duration_label']
            ?? $this->formatDurationLabel($tour->day, $tour->night)
            ?? 'Sesuai Jadwal';

        return [
            'id' => (int) $tour->id,
            'code' => $tour->code,
            'name' => $tour->name,
            'slug' => $tour->slug,
            'category_name' => $categoryName,
            'category_slug' => $categorySlug,
            'place_from' => $tour->place_from,
            'place_to' => $tour->place_to,
            'route_label' => "{$tour->place_from} → {$tour->place_to}",
            'description' => $tour->description,
            'duration_label' => $durationLabel,
            'price_adult' => $priceAdult,
            'price_adult_formatted' => $priceAdult !== null ? $this->formatIdr($priceAdult) : 'Hubungi Kami',
            'price_child' => $priceChild,
            'price_child_formatted' => $priceChild !== null ? $this->formatIdr($priceChild) : null,
            'images' => $images,
            'departures' => $departures,
            'itineraries' => $itineraries,
            'detail_url' => route('visitor.tour-detail.show', ['tourSlug' => $tour->slug]),
            'is_fallback' => false,
        ];
    }

    /**
     * @return array{
     *     default: list<array{day: int, title: string, description: ?string}>,
     *     by_variant: array<int, list<array{day: int, title: string, description: ?string}>>
     * }
     */
    private function loadItinerariesForTour(Tour $tour): array
    {
        $rows = $tour->itineraries()
            ->orderBy('day')
            ->orderBy('id')
            ->get(['tour_variant_id', 'day', 'title', 'description']);

        $defaultItems = [];
        $byVariant = [];

        foreach ($rows as $row) {
            $item = [
                'day' => (int) $row->day,
                'title' => $row->title,
                'description' => is_string($row->description) && trim($row->description) !== '' ? trim($row->description) : null,
            ];

            if ($row->tour_variant_id === null) {
                $defaultItems[] = $item;
            } else {
                $byVariant[(int) $row->tour_variant_id][] = $item;
            }
        }

        return [
            'default' => $defaultItems,
            'by_variant' => $byVariant,
        ];
    }

    /**
     * Build a safe fallback preview for /tour-detail when the tours table is empty.
     *
     * @return array<string, mixed>
     */
    private function buildDefaultFallbackDetail(): array
    {
        $defaultTour = TourSeeder::DEFAULT_TOURS[0];
        $defaultVariants = array_values(array_filter(
            TourVariantSeeder::DEFAULT_VARIANTS,
            static fn (array $variant): bool => $variant['tour_code'] === $defaultTour['code'],
        ));

        $departures = [];
        foreach ($defaultVariants as $index => $variant) {
            $dateFrom = Carbon::parse($variant['date_from']);
            $dateTo = Carbon::parse($variant['date_to']);

            $departures[] = [
                'id' => $index + 1,
                'code' => $variant['code'],
                'date_from' => $dateFrom->toDateString(),
                'date_to' => $dateTo->toDateString(),
                'month_key' => $dateFrom->format('Y-m'),
                'date_label' => $this->formatDateRange($dateFrom, $dateTo, false) ?? $dateFrom->toDateString(),
                'date_short_label' => $this->formatDateRange($dateFrom, $dateTo, true) ?? $dateFrom->toDateString(),
                'day' => (int) $variant['day'],
                'night' => (int) $variant['night'],
                'duration_label' => $this->formatDurationLabel($variant['day'], $variant['night']) ?? '-',
                'price_adult' => (float) $variant['price_adult'],
                'price_child' => (float) $variant['price_child'],
                'quota' => $variant['quota'],
                'quota_label' => $variant['quota'] !== null ? "Sisa {$variant['quota']} kursi" : 'Tersedia',
            ];
        }

        $images = array_map(
            static fn (string $assetPath): array => [
                'url' => asset($assetPath),
                'alt' => $defaultTour['name'],
            ],
            self::TOUR_SLUG_IMAGES[$defaultTour['slug']] ?? self::DEFAULT_FALLBACK_IMAGES,
        );

        return [
            'id' => null,
            'code' => $defaultTour['code'],
            'name' => $defaultTour['name'],
            'slug' => $defaultTour['slug'],
            'category_name' => 'Singapore',
            'category_slug' => 'singapore',
            'place_from' => $defaultTour['place_from'],
            'place_to' => $defaultTour['place_to'],
            'route_label' => "{$defaultTour['place_from']} → {$defaultTour['place_to']}",
            'description' => $defaultTour['description'],
            'duration_label' => $this->formatDurationLabel($defaultTour['day'], $defaultTour['night']) ?? '-',
            'price_adult' => (float) $defaultTour['price_adult'],
            'price_adult_formatted' => $this->formatIdr((float) $defaultTour['price_adult']),
            'price_child' => (float) $defaultTour['price_child'],
            'price_child_formatted' => $this->formatIdr((float) $defaultTour['price_child']),
            'images' => $images,
            'departures' => $departures,
            'itineraries' => [
                'default' => self::DEFAULT_FALLBACK_ITINERARIES,
                'by_variant' => [],
            ],
            'detail_url' => route('visitor.tour-detail'),
            'is_fallback' => true,
        ];
    }

    /**
     * @return list<array{url: string, alt: string}>
     */
    private function resolveTourImages(Tour $tour, string $categorySlug): array
    {
        $mediaPhotos = $this->tourPhotoService->getTourPhotosPayload($tour);

        if ($mediaPhotos !== []) {
            return array_map(
                static fn (array $photo): array => [
                    'url' => $photo['url'],
                    'alt' => $photo['alt'],
                ],
                $mediaPhotos,
            );
        }

        $assetPaths = self::TOUR_SLUG_IMAGES[$tour->slug]
            ?? self::CATEGORY_SLUG_IMAGES[$categorySlug]
            ?? self::DEFAULT_FALLBACK_IMAGES;

        return array_map(
            static fn (string $assetPath): array => [
                'url' => asset($assetPath),
                'alt' => $tour->name,
            ],
            $assetPaths,
        );
    }

    /**
     * @param  list<int>  $positivePrices
     * @return array{min: int, max: int, step: int}
     */
    private function computePriceRange(array $positivePrices): array
    {
        if ($positivePrices === []) {
            return [
                'min' => 5000000,
                'max' => 15000000,
                'step' => self::PRICE_STEP,
            ];
        }

        $minPrice = (int) (floor(min($positivePrices) / self::PRICE_STEP) * self::PRICE_STEP);
        $maxPrice = (int) (ceil(max($positivePrices) / self::PRICE_STEP) * self::PRICE_STEP);

        if ($minPrice < 0) {
            $minPrice = 0;
        }

        if ($maxPrice <= $minPrice) {
            $maxPrice = $minPrice + self::PRICE_STEP;
        }

        return [
            'min' => $minPrice,
            'max' => $maxPrice,
            'step' => self::PRICE_STEP,
        ];
    }

    /**
     * @param  array{q?: ?string, cat?: ?string, month?: ?string}  $filters
     * @param  list<array{id: int, name: string, slug: string}>  $categories
     * @param  list<string>  $availableMonths
     * @return array{q: string, cat: string, month: string}
     */
    private function resolveInitialFilters(array $filters, array $categories, array $availableMonths): array
    {
        $searchQuery = trim((string) ($filters['q'] ?? ''));
        $rawCategory = trim((string) ($filters['cat'] ?? ''));
        $rawMonth = trim((string) ($filters['month'] ?? ''));

        $resolvedCategory = 'All';

        if ($rawCategory !== '' && strcasecmp($rawCategory, 'All') !== 0) {
            foreach ($categories as $category) {
                if (
                    strcasecmp($category['slug'], $rawCategory) === 0
                    || strcasecmp($category['name'], $rawCategory) === 0
                ) {
                    $resolvedCategory = $category['slug'];
                    break;
                }
            }
        }

        $resolvedMonth = in_array($rawMonth, $availableMonths, true) ? $rawMonth : 'All';

        return [
            'q' => $searchQuery,
            'cat' => $resolvedCategory,
            'month' => $resolvedMonth,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $tourItems
     * @param  array{q: string, cat: string, month: string}  $filters
     * @return list<array<string, mixed>>
     */
    private function filterCatalogItems(array $tourItems, array $filters): array
    {
        $lowerQuery = Str::lower($filters['q']);

        return array_values(array_filter(
            $tourItems,
            static function (array $tourItem) use ($filters, $lowerQuery): bool {
                if ($filters['cat'] !== 'All' && $tourItem['category_slug'] !== $filters['cat']) {
                    return false;
                }

                if ($filters['month'] !== 'All' && ! in_array($filters['month'], $tourItem['months'], true)) {
                    return false;
                }

                if ($lowerQuery !== '') {
                    $haystack = Str::lower(implode(' ', [
                        (string) $tourItem['title'],
                        (string) $tourItem['code'],
                        (string) $tourItem['category'],
                        (string) $tourItem['place_from'],
                        (string) $tourItem['place_to'],
                        (string) $tourItem['short_desc'],
                    ]));

                    if (! str_contains($haystack, $lowerQuery)) {
                        return false;
                    }
                }

                return true;
            },
        ));
    }

    /**
     * Build a compact page number sequence with ellipsis markers when needed.
     *
     * @return list<int|string>
     */
    private function buildPaginationItems(int $currentPage, int $lastPage): array
    {
        if ($lastPage <= 7) {
            return range(1, $lastPage);
        }

        $items = [1];
        $windowStart = max(2, $currentPage - 1);
        $windowEnd = min($lastPage - 1, $currentPage + 1);

        if ($windowStart > 2) {
            $items[] = 'ellipsis';
        }

        for ($pageNumber = $windowStart; $pageNumber <= $windowEnd; $pageNumber++) {
            $items[] = $pageNumber;
        }

        if ($windowEnd < $lastPage - 1) {
            $items[] = 'ellipsis';
        }

        $items[] = $lastPage;

        return $items;
    }

    /**
     * @param  list<array{id: int, name: string, slug: string}>  $categories
     */
    private function buildBannerSubtitle(array $categories): string
    {
        if ($categories === []) {
            return 'Temukan jadwal keberangkatan paket tour pilihan berdasarkan bulan, durasi, serta rentang harga yang sesuai.';
        }

        $categoryNames = array_map(static fn (array $category): string => $category['name'], $categories);

        if (count($categoryNames) === 1) {
            $joinedNames = $categoryNames[0];
        } else {
            $lastName = array_pop($categoryNames);
            $joinedNames = implode(', ', $categoryNames).' dan '.$lastName;
        }

        return "Temukan jadwal keberangkatan ke {$joinedNames} berdasarkan bulan, durasi, serta rentang harga yang sesuai.";
    }

    private function formatDurationLabel(?int $dayCount, ?int $nightCount): ?string
    {
        if ($dayCount === null || $dayCount <= 0) {
            return null;
        }

        $resolvedNight = $nightCount ?? max(0, $dayCount - 1);

        return "{$dayCount} Hari {$resolvedNight} Malam";
    }

    private function formatMonthYearLabel(string $monthKey): string
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $monthKey, $matches)) {
            return $monthKey;
        }

        $year = $matches[1];
        $monthNumber = (int) $matches[2];
        $monthName = self::FULL_MONTHS[$monthNumber] ?? $matches[2];

        return "{$monthName} {$year}";
    }

    private function formatSingleDate(Carbon $date, bool $shortMonth = false): string
    {
        $monthName = $shortMonth
            ? (self::SHORT_MONTHS[$date->month] ?? $date->format('M'))
            : (self::FULL_MONTHS[$date->month] ?? $date->format('F'));

        return sprintf('%02d %s %d', $date->day, $monthName, $date->year);
    }

    private function formatDateRange(?Carbon $dateFrom, ?Carbon $dateTo, bool $shortMonth = false): ?string
    {
        if ($dateFrom === null) {
            return null;
        }

        if ($dateTo === null || $dateFrom->isSameDay($dateTo)) {
            return $this->formatSingleDate($dateFrom, $shortMonth);
        }

        $months = $shortMonth ? self::SHORT_MONTHS : self::FULL_MONTHS;

        if ($dateFrom->year === $dateTo->year && $dateFrom->month === $dateTo->month) {
            $monthName = $months[$dateFrom->month] ?? $dateFrom->format('M');

            return sprintf('%02d – %02d %s %d', $dateFrom->day, $dateTo->day, $monthName, $dateFrom->year);
        }

        if ($dateFrom->year === $dateTo->year) {
            $startMonth = $months[$dateFrom->month] ?? $dateFrom->format('M');
            $endMonth = $months[$dateTo->month] ?? $dateTo->format('M');

            return sprintf('%02d %s – %02d %s %d', $dateFrom->day, $startMonth, $dateTo->day, $endMonth, $dateTo->year);
        }

        return $this->formatSingleDate($dateFrom, $shortMonth).' – '.$this->formatSingleDate($dateTo, $shortMonth);
    }

    private function formatIdr(float $amount): string
    {
        return 'Rp '.number_format((int) round($amount), 0, ',', '.');
    }
}
