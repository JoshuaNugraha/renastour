<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Itinerary;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourVariant;
use App\Models\User;
use Database\Seeders\ItinerarySeeder;
use Database\Seeders\TourCategorySeeder;
use Database\Seeders\TourSeeder;
use Database\Seeders\TourVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TourSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_tour_variant_seeder_can_run_standalone_and_populates_categories_tours_and_variants_idempotently(): void
    {
        $this->seed(TourVariantSeeder::class);
        $this->seed(TourCategorySeeder::class);
        $this->seed(TourSeeder::class);
        $this->seed(TourVariantSeeder::class);

        $this->assertSame(3, TourCategory::query()->count());
        $this->assertSame(6, Tour::query()->count());
        $this->assertSame(4, TourVariant::query()->count());

        $singaporeIconic = Tour::query()
            ->with(['category', 'variants' => static fn ($query) => $query->orderBy('date_from')])
            ->where('code', 'RNS-SG-001')
            ->firstOrFail();

        $this->assertSame('Singapore', $singaporeIconic->category->name);
        $this->assertSame('Singapore Iconic Discovery 4H3M', $singaporeIconic->name);
        $this->assertSame('singapore-iconic-discovery-4h3m', $singaporeIconic->slug);
        $this->assertSame('Jakarta', $singaporeIconic->place_from);
        $this->assertSame('Singapore', $singaporeIconic->place_to);
        $this->assertSame(4, $singaporeIconic->day);
        $this->assertSame(3, $singaporeIconic->night);
        $this->assertSame('8900000.00', $singaporeIconic->price_adult);
        $this->assertSame('7200000.00', $singaporeIconic->price_child);
        $this->assertInstanceOf(Carbon::class, $singaporeIconic->date_from);
        $this->assertSame('2026-12-18', $singaporeIconic->date_from->toDateString());
        $this->assertSame('2026-12-21', $singaporeIconic->date_to->toDateString());
        $this->assertCount(4, $singaporeIconic->variants);

        $variantSummary = $singaporeIconic->variants
            ->map(static fn (TourVariant $variant): array => [
                'code' => $variant->code,
                'date_from' => $variant->date_from->toDateString(),
                'date_to' => $variant->date_to->toDateString(),
                'quota' => $variant->quota,
            ])
            ->all();

        $this->assertSame([
            ['code' => 'RNS-SG-001-20261218', 'date_from' => '2026-12-18', 'date_to' => '2026-12-21', 'quota' => 6],
            ['code' => 'RNS-SG-001-20270115', 'date_from' => '2027-01-15', 'date_to' => '2027-01-18', 'quota' => 10],
            ['code' => 'RNS-SG-001-20270212', 'date_from' => '2027-02-12', 'date_to' => '2027-02-15', 'quota' => 8],
            ['code' => 'RNS-SG-001-20270319', 'date_from' => '2027-03-19', 'date_to' => '2027-03-22', 'quota' => null],
        ], $variantSummary);

        $this->assertSame(1, Tour::query()->whereHas('variants')->count());
        $this->assertSame(5, Tour::query()->whereDoesntHave('variants')->count());
    }

    public function test_seeders_do_not_overwrite_existing_tour_or_variant_edits(): void
    {
        $this->seed(TourVariantSeeder::class);

        $tour = Tour::query()->where('code', 'RNS-TH-001')->firstOrFail();
        $tour->update(['price_adult' => 7990000.00]);

        $variant = TourVariant::query()->where('code', 'RNS-SG-001-20261218')->firstOrFail();
        $variant->update(['quota' => 2]);

        $this->seed(TourSeeder::class);
        $this->seed(TourVariantSeeder::class);

        $this->assertSame('7990000.00', $tour->refresh()->price_adult);
        $this->assertSame(2, $variant->refresh()->quota);
    }

    public function test_tour_and_tour_variant_track_audit_users_slug_and_relationships(): void
    {
        $user = User::factory()->superAdmin()->create();
        $this->actingAs($user);

        $category = TourCategory::factory()->create(['name' => 'Japan', 'slug' => 'japan']);
        $tour = Tour::query()->create([
            'category_id' => $category->id,
            'name' => 'Tokyo Sakura Escape 6H5M',
            'code' => 'RNS-JP-001',
            'place_from' => 'Jakarta',
            'place_to' => 'Tokyo, Japan',
            'day' => 6,
            'night' => 5,
            'price_adult' => 18500000,
            'price_child' => 16500000,
        ]);

        $variant = TourVariant::factory()->create(['tour_id' => $tour->id]);

        $this->assertSame('tokyo-sakura-escape-6h5m', $tour->slug);
        $this->assertSame($user->id, $tour->create_by);
        $this->assertSame($user->id, $variant->create_by);
        $this->assertTrue($variant->tour->is($tour));
        $this->assertSame(1, $category->tours()->count());
    }

    public function test_itinerary_seeder_can_run_standalone_and_populates_static_itineraries_idempotently(): void
    {
        $this->seed(ItinerarySeeder::class);
        $this->seed(ItinerarySeeder::class);

        $singaporeIconic = Tour::query()
            ->with(['itineraries' => static fn ($query) => $query->orderBy('day')])
            ->where('code', 'RNS-SG-001')
            ->firstOrFail();

        $this->assertSame(4, Itinerary::query()->count());
        $this->assertCount(4, $singaporeIconic->itineraries);

        $seededDays = $singaporeIconic->itineraries
            ->map(static fn (Itinerary $itinerary): array => [
                'day' => $itinerary->day,
                'title' => $itinerary->title,
                'tour_variant_id' => $itinerary->tour_variant_id,
            ])
            ->all();

        $this->assertSame([
            [
                'day' => 1,
                'title' => 'Jakarta – Singapore Changi Airport – Jewel Changi – Check-in Hotel',
                'tour_variant_id' => null,
            ],
            [
                'day' => 2,
                'title' => 'Merlion Park – Gardens by the Bay – Marina Bay Sands',
                'tour_variant_id' => null,
            ],
            [
                'day' => 3,
                'title' => 'Sentosa Island – Universal Studios Singapore – Orchard Road',
                'tour_variant_id' => null,
            ],
            [
                'day' => 4,
                'title' => 'Haji Lane – Bugis Street – Changi Airport – Jakarta',
                'tour_variant_id' => null,
            ],
        ], $seededDays);

        $firstDay = $singaporeIconic->itineraries->firstWhere('day', 1);
        $this->assertNotNull($firstDay);
        $firstDay->update(['title' => 'Custom Hari 1']);

        $this->seed(ItinerarySeeder::class);

        $this->assertSame(4, Itinerary::query()->count());
        $this->assertSame('Custom Hari 1', $firstDay->refresh()->title);
    }
}
