<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SeoRobots;
use App\Filament\Resources\TourCategories\Pages\CreateTourCategory;
use App\Filament\Resources\TourCategories\Pages\EditTourCategory;
use App\Filament\Resources\Tours\Pages\CreateTour;
use App\Filament\Resources\Tours\Pages\EditTour;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\User;
use App\Services\SeoService;
use Database\Seeders\TourSeoSeeder;
use Database\Seeders\TourVariantSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class TourSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        Storage::fake('public');
    }

    public function test_tour_seo_seeder_populates_seo_for_all_existing_categories_and_tours_idempotently(): void
    {
        $this->seed(TourVariantSeeder::class);
        $this->seed(TourSeoSeeder::class);
        $this->seed(TourSeoSeeder::class);

        $this->assertSame(9, DB::table('seo')->count());
        $this->assertSame(3, Media::query()->where('model_type', TourCategory::class)->count());

        $singaporeCategory = TourCategory::query()->with(['seo', 'media'])->where('slug', 'singapore')->firstOrFail();
        $singaporeCategoryMedia = $singaporeCategory->getSeoImageMedia();
        $this->assertNotNull($singaporeCategoryMedia);
        $singaporeCategoryMediaPath = ltrim($singaporeCategoryMedia->getPathRelativeToRoot(), '/');

        $this->assertSame('Paket Tour Singapore', $singaporeCategory->seo->title);
        $this->assertSame(SeoService::DEFAULT_AUTHOR, $singaporeCategory->seo->author);
        $this->assertSame(SeoRobots::IndexFollow->value, $singaporeCategory->seo->robots);
        $this->assertSame($singaporeCategoryMediaPath, $singaporeCategory->seo->image);
        Storage::disk('public')->assertExists($singaporeCategoryMediaPath);

        $singaporeTour = Tour::query()->with('seo')->where('code', 'RNS-SG-001')->firstOrFail();
        $this->assertSame('Singapore Iconic Discovery 4H3M', $singaporeTour->seo->title);
        $this->assertNotEmpty($singaporeTour->seo->description);
        $this->assertSame('seo-images/singapore-hero.jpg', $singaporeTour->seo->image);

        $singaporeTour->seo()->update(['title' => 'Judul SEO Custom Singapura']);

        $this->seed(TourSeoSeeder::class);

        $this->assertSame('Judul SEO Custom Singapura', $singaporeTour->refresh()->seo->title);
        $this->assertSame(9, DB::table('seo')->count());
        $this->assertSame(3, Media::query()->where('model_type', TourCategory::class)->count());
    }

    public function test_creating_and_editing_tour_category_saves_seo_and_renders_laravel_seo_tags_on_visitor_tours(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $uploadedSeoImage = UploadedFile::fake()->image('japan-og.jpg', 1200, 630);

        Livewire::test(CreateTourCategory::class)
            ->fillForm([
                'name' => 'Japan',
                'slug' => 'japan',
                'seo_image' => $uploadedSeoImage,
                'seo' => [
                    'title' => 'Paket Wisata Jepang Musim Sakura',
                    'author' => 'Tim Editorial Renas',
                    'description' => 'Katalog paket tour Jepang lengkap menuju Tokyo, Kyoto, dan Osaka.',
                    'robots' => SeoRobots::IndexFollow->value,
                    'canonical_url' => 'https://renastour.test/tours?cat=japan',
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $category = TourCategory::query()->with(['seo', 'media'])->where('slug', 'japan')->firstOrFail();
        $firstMedia = $category->getSeoImageMedia();
        $this->assertNotNull($firstMedia);
        $firstImagePath = ltrim($firstMedia->getPathRelativeToRoot(), '/');

        $this->assertSame('Paket Wisata Jepang Musim Sakura', $category->seo->title);
        $this->assertSame('Tim Editorial Renas', $category->seo->author);
        $this->assertSame('Katalog paket tour Jepang lengkap menuju Tokyo, Kyoto, dan Osaka.', $category->seo->description);
        $this->assertSame(SeoRobots::IndexFollow->value, $category->seo->robots);
        $this->assertSame('https://renastour.test/tours?cat=japan', $category->seo->canonical_url);
        $this->assertSame($firstImagePath, $category->seo->image);
        $this->assertSame('Paket Wisata Jepang Musim Sakura', $firstMedia->getCustomProperty('alt'));
        Storage::disk('public')->assertExists($firstImagePath);

        $mainDomain = (string) config('app.domain');

        $response = $this->get("http://{$mainDomain}/tours?cat=japan");
        $response->assertOk();
        $response->assertSee('<title>Paket Wisata Jepang Musim Sakura — Renas Tour</title>', false);
        $response->assertSee('name="description" content="Katalog paket tour Jepang lengkap menuju Tokyo, Kyoto, dan Osaka."', false);
        $response->assertSee('name="author" content="Tim Editorial Renas"', false);
        $response->assertSee('name="robots" content="index, follow"', false);
        $response->assertSee('rel="canonical" href="https://renastour.test/tours?cat=japan"', false);
        $response->assertSee('property="og:title" content="Paket Wisata Jepang Musim Sakura — Renas Tour"', false);
        $response->assertSee('property="og:site_name" content="Renas Tour"', false);
        $response->assertSee('property="og:image" content="', false);
        $response->assertSee($firstImagePath, false);
        $response->assertSee('property="og:image:alt" content="Paket Wisata Jepang Musim Sakura"', false);
        $response->assertSee('name="twitter:image:alt" content="Paket Wisata Jepang Musim Sakura"', false);

        $replacementImage = UploadedFile::fake()->image('japan-autumn.jpg', 1200, 630);

        Livewire::test(EditTourCategory::class, ['record' => $category->id])
            ->assertSchemaStateSet([
                'seo.title' => 'Paket Wisata Jepang Musim Sakura',
                'seo.author' => 'Tim Editorial Renas',
                'seo.robots' => SeoRobots::IndexFollow,
            ])
            ->fillForm([
                'seo_image' => [$replacementImage],
                'seo.title' => 'Tour Jepang Terbaik — Renas Tour',
                'seo.author' => 'Renas Tour',
                'seo.description' => 'Deskripsi SEO terbaru untuk kategori Jepang.',
                'seo.robots' => SeoRobots::NoIndexFollow->value,
                'seo.canonical_url' => null,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $category->refresh()->load(['seo', 'media']);
        $replacementMedia = $category->getSeoImageMedia();
        $this->assertNotNull($replacementMedia);
        $this->assertSame('Tour Jepang Terbaik — Renas Tour', $category->seo->title);
        $this->assertSame(ltrim($replacementMedia->getPathRelativeToRoot(), '/'), $category->seo->image);
        $this->assertNotSame($firstImagePath, $category->seo->image);
        $this->assertDatabaseMissing('media', ['id' => $firstMedia->id]);
        Storage::disk('public')->assertMissing($firstImagePath);
        Storage::disk('public')->assertExists((string) $category->seo->image);

        $updatedResponse = $this->get("http://{$mainDomain}/tours?cat=japan");
        $updatedResponse->assertOk();
        $updatedResponse->assertSee('<title>Tour Jepang Terbaik — Renas Tour</title>', false);
        $updatedResponse->assertDontSee('Renas Tour — Renas Tour', false);
        $updatedResponse->assertSee('name="robots" content="noindex, follow"', false);
    }

    public function test_tour_form_has_no_seo_inputs_and_automatically_syncs_seo_on_create_and_update(): void
    {
        $employee = User::factory()->employee()->create();
        $category = TourCategory::factory()->create(['name' => 'Korea', 'slug' => 'korea']);
        $this->actingAs($employee);

        $createComponent = Livewire::test(CreateTour::class)
            ->assertOk()
            ->assertSchemaComponentDoesNotExist('seo.title')
            ->assertSchemaComponentDoesNotExist('seo.description')
            ->assertSchemaComponentDoesNotExist('seo.image')
            ->assertSchemaComponentDoesNotExist('seo_image');

        $createComponent
            ->fillForm([
                'category_id' => $category->id,
                'code' => 'RNS-KR-001',
                'name' => 'Seoul Autumn Romantic 5H4M',
                'slug' => 'seoul-autumn-romantic-5h4m',
                'place_from' => 'Jakarta',
                'place_to' => 'Seoul & Nami Island, Korea',
                'description' => 'Liburan musim gugur ke Seoul dan Nami Island bersama tour leader.',
                'is_active' => true,
                'date_from' => '2027-10-12',
                'date_to' => '2027-10-16',
                'day' => 5,
                'night' => 4,
                'price_adult' => 14900000,
                'price_child' => 12900000,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $tour = Tour::query()->with('seo')->where('code', 'RNS-KR-001')->firstOrFail();
        $this->assertSame('Seoul Autumn Romantic 5H4M', $tour->seo->title);
        $this->assertSame('Liburan musim gugur ke Seoul dan Nami Island bersama tour leader.', $tour->seo->description);
        $this->assertSame(SeoService::DEFAULT_AUTHOR, $tour->seo->author);
        $this->assertSame(SeoRobots::IndexFollow->value, $tour->seo->robots);
        $this->assertNotNull($tour->seo->image);
        Storage::disk('public')->assertExists($tour->seo->image);

        $mainDomain = (string) config('app.domain');

        $response = $this->get("http://{$mainDomain}/tour-detail/{$tour->slug}");
        $response->assertOk();
        $response->assertSee('<title>Seoul Autumn Romantic 5H4M — Renas Tour</title>', false);
        $response->assertSee('name="description" content="Liburan musim gugur ke Seoul dan Nami Island bersama tour leader."', false);
        $response->assertSee('name="author" content="Renas Tour"', false);
        $response->assertSee('name="robots" content="index, follow"', false);
        $response->assertSee("rel=\"canonical\" href=\"http://{$mainDomain}/tour-detail/{$tour->slug}\"", false);
        $response->assertSee('property="og:title" content="Seoul Autumn Romantic 5H4M — Renas Tour"', false);
        $response->assertSee($tour->seo->image, false);

        Livewire::test(EditTour::class, ['record' => $tour->id])
            ->assertOk()
            ->assertSchemaComponentDoesNotExist('seo.title')
            ->assertSchemaComponentDoesNotExist('seo.description')
            ->fillForm([
                'name' => 'Seoul Winter Wonderland 6H5M',
                'description' => 'Menikmati salju di Nami Island dan ski resort Korea Selatan.',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $tour->refresh()->load('seo');
        $this->assertSame('Seoul Winter Wonderland 6H5M', $tour->seo->title);
        $this->assertSame('Menikmati salju di Nami Island dan ski resort Korea Selatan.', $tour->seo->description);

        $this->get("http://{$mainDomain}/tour-detail/{$tour->slug}")
            ->assertOk()
            ->assertSee('<title>Seoul Winter Wonderland 6H5M — Renas Tour</title>', false)
            ->assertSee('name="description" content="Menikmati salju di Nami Island dan ski resort Korea Selatan."', false);
    }

    public function test_creating_tour_and_category_without_seo_inputs_auto_populates_seo_and_deleting_cleans_up_seo_row(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(CreateTourCategory::class)
            ->fillForm([
                'name' => 'Malaysia',
                'slug' => 'malaysia',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = TourCategory::query()->with('seo')->where('slug', 'malaysia')->firstOrFail();
        $this->assertSame('Paket Tour Malaysia', $category->seo->title);
        $this->assertSame(SeoService::DEFAULT_AUTHOR, $category->seo->author);
        $this->assertNotEmpty($category->seo->description);

        Livewire::test(CreateTour::class)
            ->fillForm([
                'category_id' => $category->id,
                'code' => 'RNS-MY-001',
                'name' => 'Kuala Lumpur Genting 3H2M',
                'slug' => 'kuala-lumpur-genting-3h2m',
                'place_from' => 'Jakarta',
                'place_to' => 'Kuala Lumpur, Malaysia',
                'description' => 'Menikmati Menara Kembar Petronas dan Genting Highlands.',
                'is_active' => true,
                'date_from' => '2027-05-10',
                'date_to' => '2027-05-12',
                'day' => 3,
                'night' => 2,
                'price_adult' => 5400000,
                'price_child' => 4500000,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $tour = Tour::query()->with('seo')->where('code', 'RNS-MY-001')->firstOrFail();
        $this->assertSame('Kuala Lumpur Genting 3H2M', $tour->seo->title);
        $this->assertSame('Menikmati Menara Kembar Petronas dan Genting Highlands.', $tour->seo->description);

        $tourId = $tour->id;
        $categoryId = $category->id;

        $categoryMedia = $category
            ->addMedia(public_path('assets/images/singapore-hero.jpg'))
            ->preservingOriginal()
            ->toMediaCollection(TourCategory::SEO_IMAGE_MEDIA_COLLECTION, 'public');
        $categoryMediaPath = ltrim($categoryMedia->getPathRelativeToRoot(), '/');

        $this->assertFalse((bool) $category->delete());
        $this->assertDatabaseHas('media', ['id' => $categoryMedia->id]);
        Storage::disk('public')->assertExists($categoryMediaPath);

        $tour->delete();
        $this->assertDatabaseMissing('seo', ['model_type' => Tour::class, 'model_id' => $tourId]);

        $category->delete();
        $this->assertDatabaseMissing('seo', ['model_type' => TourCategory::class, 'model_id' => $categoryId]);
        $this->assertDatabaseMissing('media', ['id' => $categoryMedia->id]);
        Storage::disk('public')->assertMissing($categoryMediaPath);
    }
}
