<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SeoRobots;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use App\Services\SeoService;
use Database\Seeders\GalleryCategorySeeder;
use Database\Seeders\GallerySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class VisitorGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_gallery_seeders_populate_static_categories_photos_spatie_media_and_seo_idempotently(): void
    {
        $this->seed(GalleryCategorySeeder::class);
        $this->seed(GallerySeeder::class);
        $this->seed(GalleryCategorySeeder::class);
        $this->seed(GallerySeeder::class);

        $this->assertSame(4, GalleryCategory::query()->count());
        $this->assertSame(8, Gallery::query()->count());
        $this->assertSame(4, Media::query()->where('model_type', GalleryCategory::class)->count());
        $this->assertSame(8, Media::query()->where('model_type', Gallery::class)->count());
        $this->assertSame(4, DB::table('seo')->where('model_type', GalleryCategory::class)->count());
        $this->assertSame(8, DB::table('seo')->where('model_type', Gallery::class)->count());
        $this->assertTrue(File::exists(public_path('assets/images/singapore-hero.jpg')));
        $this->assertTrue(File::exists(public_path('assets/images/vietnam-danang.jpg')));

        $marinaBay = Gallery::query()
            ->with(['category', 'media', 'seo'])
            ->where('slug', 'senja-di-marina-bay-sands')
            ->firstOrFail();

        $this->assertSame('singapore', $marinaBay->category->slug);
        $this->assertSame('Singapura', $marinaBay->location);
        $this->assertSame('Senja Marina Bay Sands', $marinaBay->alt);
        $this->assertTrue($marinaBay->is_wide);
        $this->assertTrue($marinaBay->is_active);
        $this->assertSame('Senja di Marina Bay Sands', $marinaBay->seo->title);
        $this->assertSame(SeoService::DEFAULT_AUTHOR, $marinaBay->seo->author);
        $this->assertSame(SeoRobots::IndexFollow->value, $marinaBay->seo->robots);

        $marinaMedia = $marinaBay->getImageMedia();
        $this->assertNotNull($marinaMedia);
        $this->assertSame('Senja Marina Bay Sands', $marinaMedia->getCustomProperty('alt'));
        Storage::disk('public')->assertExists(ltrim($marinaMedia->getPathRelativeToRoot(), '/'));

        $marinaBay->update(['title' => 'Judul Custom Dipertahankan']);
        $this->seed(GallerySeeder::class);

        $this->assertSame(8, Gallery::query()->count());
        $this->assertSame('Judul Custom Dipertahankan', $marinaBay->refresh()->title);
    }

    public function test_visitor_gallery_renders_dynamic_categories_active_photos_alt_text_and_seo_without_n_plus_one(): void
    {
        $this->seed(GallerySeeder::class);

        $singaporeCategory = GalleryCategory::query()->where('slug', 'singapore')->firstOrFail();
        Gallery::factory()->inactive()->create([
            'category_id' => $singaporeCategory->id,
            'title' => 'Foto Nonaktif Tersembunyi',
            'slug' => 'foto-nonaktif-tersembunyi',
            'alt' => 'Alt Foto Nonaktif',
        ]);

        $mainDomain = (string) config('app.domain');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->get("http://{$mainDomain}/gallery");

        $galleryQueries = array_filter(
            DB::getQueryLog(),
            static fn (array $entry): bool => preg_match('/from ["`]?galleries["`]?|from ["`]?gallery_categories["`]?/i', (string) $entry['query']) === 1,
        );
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertLessThanOrEqual(3, count($galleryQueries));

        $response->assertSee('Gallery Perjalanan');
        $response->assertSeeInOrder(['Semua', 'Singapore', 'Thailand', 'Vietnam', 'Momen Peserta']);
        $response->assertSeeInOrder([
            'Senja di Marina Bay Sands',
            'Jewel Changi Rain Vortex',
            'Matahari Terbenam Wat Arun',
            'Kebersamaan Peserta Tour',
            'Laguna Toska Phi Phi',
            'Pagi Berkabut Ha Long Bay',
            'Malam Lampion Hoi An',
            'Golden Bridge Ba Na Hills',
        ]);
        $response->assertSee('class="gal-item wide"', false);
        $response->assertSee('<span style="font-size: 0.8rem; opacity: 0.85;">Singapore</span>', false);
        $response->assertSee('<span style="font-size: 0.8rem; opacity: 0.85;">Thailand</span>', false);
        $response->assertSee('<span style="font-size: 0.8rem; opacity: 0.85;">Vietnam</span>', false);
        $response->assertSee('<span style="font-size: 0.8rem; opacity: 0.85;">Momen Peserta</span>', false);
        $response->assertDontSee('<span style="font-size: 0.8rem; opacity: 0.85;">Bangkok, Thailand</span>', false);
        $response->assertSee('alt="Senja Marina Bay Sands"', false);
        $response->assertSee('alt="Golden Bridge Da Nang"', false);
        $response->assertDontSee('Foto Nonaktif Tersembunyi');

        $response->assertSee('<title>Gallery Perjalanan — Renas Tour</title>', false);
        $response->assertSee('property="og:image:alt" content="Senja Marina Bay Sands"', false);
        $response->assertSee('name="twitter:image:alt" content="Senja Marina Bay Sands"', false);
        $response->assertSee("rel=\"canonical\" href=\"http://{$mainDomain}/gallery\"", false);
        $response->assertSee('<script type="application/ld+json">', false);
        $response->assertSee('"@type":"ImageGallery"', false);
        $response->assertSee('"@type":"ImageObject"', false);
        $response->assertSee('"caption":"Senja Marina Bay Sands"', false);
    }

    public function test_visitor_gallery_category_query_switches_active_filter_and_renders_category_seo(): void
    {
        $this->seed(GallerySeeder::class);

        $singaporeCategory = GalleryCategory::query()->with(['media', 'seo'])->where('slug', 'singapore')->firstOrFail();
        $singaporeCoverMedia = $singaporeCategory->getCoverImageMedia();
        $this->assertNotNull($singaporeCoverMedia);
        $singaporeCoverPath = ltrim($singaporeCoverMedia->getPathRelativeToRoot(), '/');

        $mainDomain = (string) config('app.domain');
        $response = $this->get("http://{$mainDomain}/gallery?cat=singapore");

        $response->assertOk();
        $response->assertSee('<title>Gallery Singapore — Renas Tour</title>', false);
        $response->assertSee('name="description" content="Dokumentasi destinasi ikonik dan pengalaman perjalanan peserta Renas Tour di Singapura."', false);
        $response->assertSee('property="og:image" content="', false);
        $response->assertSee($singaporeCoverPath, false);
        $response->assertSee('property="og:image:alt" content="Gallery Perjalanan Singapore Renas Tour"', false);
        $response->assertSee('name="twitter:image:alt" content="Gallery Perjalanan Singapore Renas Tour"', false);
        $response->assertSee("rel=\"canonical\" href=\"http://{$mainDomain}/gallery?cat=singapore\"", false);
        $response->assertSee('"@type":"ImageGallery"', false);
        $response->assertSee('"caption":"Senja Marina Bay Sands"', false);
        $response->assertDontSee('"caption":"Golden Bridge Da Nang"', false);

        $galleryData = $response->viewData('gallery');
        $this->assertSame('singapore', $galleryData['active_category']);
        $this->assertSame($singaporeCategory->id, $galleryData['selected_category']?->id);
    }

    public function test_visitor_gallery_shows_empty_state_when_no_active_galleries_exist(): void
    {
        $category = GalleryCategory::factory()->create(['name' => 'Singapore', 'slug' => 'singapore']);
        Gallery::factory()->inactive()->create([
            'category_id' => $category->id,
            'title' => 'Hidden Inactive Photo',
        ]);

        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/gallery")
            ->assertOk()
            ->assertSee('Belum ada foto gallery tersedia')
            ->assertDontSee('Hidden Inactive Photo');
    }

    public function test_visitor_gallery_escapes_untrusted_html_in_category_and_gallery_fields(): void
    {
        $category = GalleryCategory::factory()->create([
            'name' => 'Destinasi <b>Special</b>',
            'slug' => 'destinasi-special',
        ]);

        Gallery::factory()->create([
            'category_id' => $category->id,
            'title' => 'Foto <script>alert("xss")</script> Aman',
            'slug' => 'foto-aman-xss',
            'location' => 'Lokasi <img src=x onerror=alert(1)> Aman',
            'alt' => 'Alt "quoted" <script>bad()</script>',
            'is_active' => true,
        ]);

        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/gallery")
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('<script>bad()</script>', false);
    }

    public function test_visitor_gallery_renders_video_cards_lightbox_attributes_and_video_object_seo(): void
    {
        $category = GalleryCategory::factory()->create([
            'name' => 'Singapore',
            'slug' => 'singapore',
        ]);

        $minimalMp4Content = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08free";

        $videoWithPoster = Gallery::factory()->video()->create([
            'category_id' => $category->id,
            'title' => 'Video Marina Bay Night Show',
            'slug' => 'video-marina-bay-night-show',
            'location' => 'Singapura',
            'alt' => 'Pertunjukan Air Mancur Marina Bay Sands',
            'description' => 'Dokumentasi video pertunjukan malam Marina Bay Sands bersama Renas Tour.',
            'sequence' => 1,
            'is_wide' => true,
            'is_active' => true,
        ]);

        $videoMedia = $videoWithPoster
            ->addMedia(UploadedFile::fake()->createWithContent('marina-night.mp4', $minimalMp4Content))
            ->toMediaCollection(Gallery::VIDEO_MEDIA_COLLECTION, 'public');

        $posterMedia = $videoWithPoster
            ->addMedia(public_path('assets/images/singapore-hero.jpg'))
            ->preservingOriginal()
            ->toMediaCollection(Gallery::MEDIA_COLLECTION, 'public');

        $videoWithoutPoster = Gallery::factory()->video()->create([
            'category_id' => $category->id,
            'title' => 'Video Jewel Changi Walk',
            'slug' => 'video-jewel-changi-walk',
            'location' => 'Singapura',
            'alt' => 'Video Jalan Santai di Jewel Changi',
            'sequence' => 2,
            'is_active' => true,
        ]);

        $secondVideoMedia = $videoWithoutPoster
            ->addMedia(UploadedFile::fake()->createWithContent('jewel-walk.mp4', $minimalMp4Content))
            ->toMediaCollection(Gallery::VIDEO_MEDIA_COLLECTION, 'public');

        $mainDomain = (string) config('app.domain');

        $allResponse = $this->get("http://{$mainDomain}/gallery");
        $allResponse->assertOk();
        $allResponse->assertSee('gal-item--video', false);
        $allResponse->assertSee('data-type="video"', false);
        $allResponse->assertSee('data-video-src="'.$videoMedia->getUrl().'"', false);
        $allResponse->assertSee('data-poster="'.$posterMedia->getUrl().'"', false);
        $allResponse->assertSee($secondVideoMedia->getUrl().'#t=0.1', false);
        $allResponse->assertSee('id="v5-lb-video"', false);
        $allResponse->assertSee('"@type":"VideoObject"', false);
        $allResponse->assertSee('"name":"Video Marina Bay Night Show"', false);
        $allResponse->assertSee('"contentUrl":"'.str_replace('/', '\/', $videoMedia->getUrl()).'"', false);

        $categoryResponse = $this->get("http://{$mainDomain}/gallery?cat=singapore");
        $categoryResponse->assertOk();
        $categoryResponse->assertSee('"@type":"VideoObject"', false);
        $categoryResponse->assertSee('"name":"Video Jewel Changi Walk"', false);
    }
}
