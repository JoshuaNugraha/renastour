<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourVariant;
use Database\Seeders\TourVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VisitorToursTest extends TestCase
{
    use RefreshDatabase;

    public function test_tours_page_renders_only_active_tours_and_dynamic_filters_from_database_without_n_plus_one(): void
    {
        $this->seed(TourVariantSeeder::class);

        $japanCategory = TourCategory::factory()->create([
            'name' => 'Japan',
            'slug' => 'japan',
        ]);

        $japanTour = Tour::factory()->create([
            'category_id' => $japanCategory->id,
            'code' => 'RNS-JP-001',
            'name' => 'Tokyo Sakura Escape 6H5M',
            'slug' => 'tokyo-sakura-escape-6h5m',
            'place_from' => 'Jakarta',
            'place_to' => 'Tokyo, Japan',
            'description' => 'Menikmati bunga sakura di Tokyo dan Gunung Fuji.',
            'date_from' => '2027-04-10',
            'date_to' => '2027-04-15',
            'day' => 6,
            'night' => 5,
            'price_adult' => 18500000,
            'price_child' => 16500000,
            'is_active' => true,
        ]);

        Tour::factory()->inactive()->create([
            'category_id' => $japanCategory->id,
            'name' => 'Hidden Inactive Japan Tour',
            'slug' => 'hidden-inactive-japan-tour',
        ]);

        $mainDomain = (string) config('app.domain');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->get("http://{$mainDomain}/tours");

        $tourQueries = array_filter(
            DB::getQueryLog(),
            static fn (array $entry): bool => preg_match('/from ["`]?tours["`]?|from ["`]?tour_variants["`]?|from ["`]?tour_categories["`]?/i', (string) $entry['query']) === 1,
        );
        DB::disableQueryLog();

        $response->assertOk();
        $response->assertSee('Menampilkan 1-6 dari 7 paket tour (Halaman 1 dari 2)');
        $response->assertSee('Japan');
        $response->assertSee('6 Hari 5 Malam');
        $response->assertSee('April 2027');
        $response->assertSee("http://{$mainDomain}/tour-detail/bangkok-pattaya-golden-heritage-5h4m", false);
        $response->assertSee("http://{$mainDomain}/tours?page=2", false);
        $response->assertDontSee('Hidden Inactive Japan Tour');
        $this->assertLessThanOrEqual(4, count($tourQueries));

        $pageOneCatalog = $response->viewData('catalog');
        $this->assertCount(6, $pageOneCatalog['initial_tours']);
        $this->assertSame(1, $pageOneCatalog['pagination']['current_page']);
        $this->assertSame(2, $pageOneCatalog['pagination']['last_page']);
        $this->assertSame(7, $pageOneCatalog['pagination']['total']);

        $pageTwoResponse = $this->get("http://{$mainDomain}/tours?page=2");
        $pageTwoResponse->assertOk();
        $pageTwoResponse->assertSee('Menampilkan 7 dari 7 paket tour (Halaman 2 dari 2)');
        $pageTwoResponse->assertSee($japanTour->name);
        $pageTwoResponse->assertSee('Jakarta → Tokyo, Japan');
        $pageTwoResponse->assertSee('Rp 18.500.000');
        $pageTwoResponse->assertSee("http://{$mainDomain}/tour-detail/{$japanTour->slug}", false);

        $pageTwoCatalog = $pageTwoResponse->viewData('catalog');
        $this->assertCount(1, $pageTwoCatalog['initial_tours']);
        $this->assertSame([$japanTour->slug], array_column($pageTwoCatalog['initial_tours'], 'slug'));
        $this->assertSame(2, $pageTwoCatalog['pagination']['current_page']);
    }

    public function test_tours_page_paginates_max_six_items_per_page_and_preserves_active_filters(): void
    {
        $japanCategory = TourCategory::factory()->create([
            'name' => 'Japan',
            'slug' => 'japan',
        ]);
        $koreaCategory = TourCategory::factory()->create([
            'name' => 'Korea',
            'slug' => 'korea',
        ]);

        for ($index = 1; $index <= 13; $index++) {
            Tour::factory()->create([
                'category_id' => $japanCategory->id,
                'code' => sprintf('RNS-JP-%03d', $index),
                'name' => "Japan Discovery Package {$index}",
                'slug' => "japan-discovery-package-{$index}",
                'is_active' => true,
            ]);
        }

        Tour::factory()->create([
            'category_id' => $koreaCategory->id,
            'code' => 'RNS-KR-001',
            'name' => 'Korea Winter Package',
            'slug' => 'korea-winter-package',
            'is_active' => true,
        ]);

        $mainDomain = (string) config('app.domain');

        $pageOne = $this->get("http://{$mainDomain}/tours?cat=japan");
        $pageOne->assertOk();
        $pageOne->assertSee('Menampilkan 1-6 dari 13 paket tour (Halaman 1 dari 3)');
        $pageOne->assertSee("http://{$mainDomain}/tours?cat=japan&amp;page=2", false);
        $this->assertCount(6, $pageOne->viewData('catalog')['initial_tours']);
        $this->assertSame([1, 2, 3], $pageOne->viewData('catalog')['pagination']['pages']);

        $pageTwo = $this->get("http://{$mainDomain}/tours?cat=japan&page=2");
        $pageTwo->assertOk();
        $pageTwo->assertSee('Menampilkan 7-12 dari 13 paket tour (Halaman 2 dari 3)');
        $this->assertCount(6, $pageTwo->viewData('catalog')['initial_tours']);
        $this->assertSame('japan-discovery-package-7', $pageTwo->viewData('catalog')['initial_tours'][0]['slug']);

        $pageThree = $this->get("http://{$mainDomain}/tours?cat=japan&page=99");
        $pageThree->assertOk();
        $pageThree->assertSee('Menampilkan 13 dari 13 paket tour (Halaman 3 dari 3)');
        $this->assertCount(1, $pageThree->viewData('catalog')['initial_tours']);
        $this->assertSame('japan-discovery-package-13', $pageThree->viewData('catalog')['initial_tours'][0]['slug']);
        $this->assertSame(3, $pageThree->viewData('catalog')['pagination']['current_page']);

        $singlePageCategory = $this->get("http://{$mainDomain}/tours?cat=korea");
        $singlePageCategory->assertOk();
        $singlePageCategory->assertSee('Menampilkan 1 paket tour');
        $this->assertSame(1, $singlePageCategory->viewData('catalog')['pagination']['last_page']);
        $this->assertMatchesRegularExpression(
            '/<nav\b[^>]*id="v5-pagination"[^>]*\bhidden\b[^>]*>\s*<\/nav>/',
            $singlePageCategory->getContent(),
        );
    }

    public function test_tours_page_applies_query_filters_for_category_month_and_search(): void
    {
        $this->seed(TourVariantSeeder::class);
        $mainDomain = (string) config('app.domain');

        $thailandResponse = $this->get("http://{$mainDomain}/tours?cat=Thailand")
            ->assertOk()
            ->assertSee('Menampilkan 2 paket tour');
        $thailandInitialSlugs = array_column($thailandResponse->viewData('catalog')['initial_tours'], 'slug');
        $this->assertSame([
            'bangkok-pattaya-golden-heritage-5h4m',
            'phuket-phi-phi-island-escape-4h3m',
        ], $thailandInitialSlugs);

        $vietnamResponse = $this->get("http://{$mainDomain}/tours?cat=vietnam")
            ->assertOk()
            ->assertSee('Menampilkan 2 paket tour');
        $vietnamInitialSlugs = array_column($vietnamResponse->viewData('catalog')['initial_tours'], 'slug');
        $this->assertSame([
            'hanoi-ha-long-bay-cruise-5h4m',
            'da-nang-golden-bridge-hoi-an-4h3m',
        ], $vietnamInitialSlugs);

        $searchResponse = $this->get("http://{$mainDomain}/tours?q=Ha+Long")
            ->assertOk()
            ->assertSee('Menampilkan 1 paket tour');
        $searchInitialSlugs = array_column($searchResponse->viewData('catalog')['initial_tours'], 'slug');
        $this->assertSame(['hanoi-ha-long-bay-cruise-5h4m'], $searchInitialSlugs);

        $monthResponse = $this->get("http://{$mainDomain}/tours?month=2027-03")
            ->assertOk()
            ->assertSee('Menampilkan 2 paket tour');
        $monthInitialSlugs = array_column($monthResponse->viewData('catalog')['initial_tours'], 'slug');
        $this->assertSame([
            'singapore-iconic-discovery-4h3m',
            'da-nang-golden-bridge-hoi-an-4h3m',
        ], $monthInitialSlugs);
    }

    public function test_tours_page_shows_empty_state_when_no_active_tours_exist(): void
    {
        Tour::factory()->inactive()->create([
            'name' => 'Inactive Only Tour',
        ]);

        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/tours")
            ->assertOk()
            ->assertSee('Menampilkan 0 paket tour')
            ->assertSee('Belum ada paket tour tersedia')
            ->assertDontSee('Inactive Only Tour');
    }

    public function test_tour_detail_slug_route_renders_dynamic_tour_active_variants_and_itineraries_from_database(): void
    {
        $category = TourCategory::factory()->create([
            'name' => 'Japan',
            'slug' => 'japan',
        ]);

        $tour = Tour::factory()->create([
            'category_id' => $category->id,
            'code' => 'RNS-JP-010',
            'name' => 'Osaka Kyoto Autumn 5H4M',
            'slug' => 'osaka-kyoto-autumn-5h4m',
            'place_from' => 'Jakarta',
            'place_to' => 'Osaka & Kyoto, Japan',
            'description' => 'Jelajahi kuil bersejarah Kyoto dan kuliner Dotonbori Osaka.',
            'day' => 5,
            'night' => 4,
            'price_adult' => 17900000,
            'price_child' => 15900000,
            'is_active' => true,
        ]);

        $firstActiveVariant = TourVariant::factory()->create([
            'tour_id' => $tour->id,
            'code' => 'RNS-JP-010-20271010',
            'date_from' => '2027-10-10',
            'date_to' => '2027-10-14',
            'day' => 5,
            'night' => 4,
            'price_adult' => 17500000,
            'price_child' => 15500000,
            'quota' => 7,
            'is_active' => true,
        ]);

        TourVariant::factory()->create([
            'tour_id' => $tour->id,
            'code' => 'RNS-JP-010-20271105',
            'date_from' => '2027-11-05',
            'date_to' => '2027-11-09',
            'day' => 5,
            'night' => 4,
            'price_adult' => 18200000,
            'price_child' => 16200000,
            'quota' => null,
            'is_active' => true,
        ]);

        TourVariant::factory()->inactive()->create([
            'tour_id' => $tour->id,
            'code' => 'RNS-JP-010-INACTIVE',
            'date_from' => '2027-12-01',
            'date_to' => '2027-12-05',
            'day' => 5,
            'night' => 4,
            'price_adult' => 19900000,
            'price_child' => 17900000,
            'quota' => 4,
        ]);

        DB::table('itineraries')->insert([
            [
                'tour_id' => $tour->id,
                'tour_variant_id' => $firstActiveVariant->id,
                'day' => 1,
                'title' => 'Jakarta – Kansai Airport – Dotonbori',
                'description' => 'Tiba di Osaka dan berjalan santai di kawasan Dotonbori.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tour_id' => $tour->id,
                'tour_variant_id' => $firstActiveVariant->id,
                'day' => 2,
                'title' => 'Kyoto Fushimi Inari & Arashiyama Spesial Oktober',
                'description' => 'Kunjungan khusus musim gugur Oktober di Kyoto.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $mainDomain = (string) config('app.domain');

        $response = $this->get("http://{$mainDomain}/tour-detail/{$tour->slug}");

        $response->assertOk();
        $response->assertSee('Osaka Kyoto Autumn 5H4M');
        $response->assertSee('Jelajahi kuil bersejarah Kyoto dan kuliner Dotonbori Osaka.');
        $response->assertSee('Japan');
        $response->assertSee('5 Hari 4 Malam');
        $response->assertSee('Jakarta → Osaka &amp; Kyoto, Japan', false);
        $response->assertSee('Rp 17.500.000');
        $response->assertSee('Anak (2–11 tahun): Rp 15.500.000');
        $response->assertSee('10 – 14 Okt 2027');
        $response->assertSee('Sisa 7 kursi');
        $response->assertSee('05 – 09 Nov 2027');
        $response->assertSee('Tersedia');
        $response->assertSee('Kyoto Fushimi Inari &amp; Arashiyama Spesial Oktober', false);
        $response->assertDontSee('01 – 05 Des 2027');
        $response->assertDontSee('RNS-JP-010-INACTIVE');

        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'class="detail-itinerary"'),
            strpos($html, 'class="booking-card detail-booking"'),
        );
        $this->assertMatchesRegularExpression('/<details class="itin-item"\s+open>\s*<summary class="itin-summary">.*?Hari 1.*?Jakarta – Kansai Airport – Dotonbori/s', $html);
        $this->assertMatchesRegularExpression('/<details class="itin-item">\s*<summary class="itin-summary">.*?Hari 2.*?Kyoto Fushimi Inari/s', $html);
    }

    public function test_tour_detail_returns_404_for_missing_or_inactive_tour(): void
    {
        $inactiveTour = Tour::factory()->inactive()->create([
            'slug' => 'closed-package-2026',
        ]);

        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/tour-detail/{$inactiveTour->slug}")->assertNotFound();
        $this->get("http://{$mainDomain}/tour-detail/paket-tidak-ada")->assertNotFound();
        $this->get("http://{$mainDomain}/tour-detail?slug={$inactiveTour->slug}")->assertNotFound();
    }

    public function test_tour_detail_default_route_renders_first_active_tour_from_database_when_available(): void
    {
        $category = TourCategory::factory()->create(['name' => 'Korea', 'slug' => 'korea']);
        Tour::factory()->inactive()->create([
            'category_id' => $category->id,
            'name' => 'Inactive First Tour',
        ]);
        $activeTour = Tour::factory()->create([
            'category_id' => $category->id,
            'name' => 'Seoul Nami Island 5H4M',
            'slug' => 'seoul-nami-island-5h4m',
            'is_active' => true,
        ]);

        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/tour-detail")
            ->assertOk()
            ->assertSee($activeTour->name)
            ->assertDontSee('Inactive First Tour');

        $this->get("http://{$mainDomain}/tour-detail?slug={$activeTour->slug}")
            ->assertOk()
            ->assertSee($activeTour->name);
    }

    public function test_tour_detail_with_all_variants_inactive_shows_whatsapp_fallback_instead_of_payment_button(): void
    {
        $tour = Tour::factory()->create([
            'name' => 'Bali Private Retreat',
            'slug' => 'bali-private-retreat',
            'is_active' => true,
        ]);

        TourVariant::factory()->inactive()->create([
            'tour_id' => $tour->id,
        ]);

        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/tour-detail/{$tour->slug}")
            ->assertOk()
            ->assertSee('Tanya Jadwal via WhatsApp')
            ->assertDontSee('Lanjut ke Info Peserta')
            ->assertDontSee('Lanjut ke Pembayaran');
    }

    public function test_visitor_tours_and_tour_detail_escape_untrusted_html_in_tour_fields(): void
    {
        $category = TourCategory::factory()->create([
            'name' => 'Special <b>Dest</b>',
            'slug' => 'special-dest',
        ]);

        $tour = Tour::factory()->create([
            'category_id' => $category->id,
            'name' => 'Tour <script>alert("xss")</script> Aman',
            'slug' => 'tour-aman-xss-check',
            'description' => 'Deskripsi <img src=x onerror=alert(1)> aman.',
            'is_active' => true,
        ]);

        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/tours")
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);

        $this->get("http://{$mainDomain}/tour-detail/{$tour->slug}")
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_tour_detail_slug_route_returns_404_on_admin_subdomain(): void
    {
        $adminDomain = (string) config('app.admin_domain');

        $this->get("http://{$adminDomain}/tour-detail/singapore-iconic-discovery-4h3m")
            ->assertNotFound();
    }
}
