<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\GalleryMediaType;
use App\Enums\SeoRobots;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use App\Models\TourCategory;
use App\Services\GalleryService;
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

    public function test_gallery_seeders_populate_categorized_folder_media_spatie_and_seo_idempotently(): void
    {
        $this->seed(GalleryCategorySeeder::class);
        $this->seed(GallerySeeder::class);
        $this->seed(GalleryCategorySeeder::class);
        $this->seed(GallerySeeder::class);

        $this->assertSame(4, GalleryCategory::query()->count());
        $this->assertSame(
            ['Dubai', 'Japan', 'Thailand', 'Tiongkok'],
            GalleryCategory::query()->orderBy('sequence')->pluck('name')->all(),
        );
        $this->assertSame(23, Gallery::query()->count());
        $this->assertSame(20, Gallery::query()->where('media_type', GalleryMediaType::Image)->count());
        $this->assertSame(3, Gallery::query()->where('media_type', GalleryMediaType::Video)->count());
        $this->assertSame(4, Media::query()->where('model_type', GalleryCategory::class)->count());
        $this->assertSame(23, Media::query()->where('model_type', Gallery::class)->count());
        $this->assertSame(4, DB::table('seo')->where('model_type', GalleryCategory::class)->count());
        $this->assertSame(23, DB::table('seo')->where('model_type', Gallery::class)->count());
        $this->assertTrue(File::exists(public_path('assets/gallery/Dubai/01-desert-safari-dubai.jpg')));
        $this->assertTrue(File::exists(public_path('assets/gallery/Tiongkok/05-sapaan-peserta-chunxi-road-chengdu.mp4')));

        $sakuraGroup = Gallery::query()
            ->with(['category', 'media', 'seo'])
            ->where('slug', 'kebersamaan-di-bawah-pohon-sakura-jepang')
            ->firstOrFail();

        $this->assertSame('japan', $sakuraGroup->category->slug);
        $this->assertSame(GalleryMediaType::Image, $sakuraGroup->media_type);
        $this->assertSame('Jepang', $sakuraGroup->location);
        $this->assertSame('Rombongan peserta Renas Tour berfoto di bawah pohon sakura Jepang', $sakuraGroup->alt);
        $this->assertTrue($sakuraGroup->is_wide);
        $this->assertTrue($sakuraGroup->is_active);
        $this->assertSame('Kebersamaan di Bawah Pohon Sakura Jepang', $sakuraGroup->seo->title);
        $this->assertSame(SeoService::DEFAULT_AUTHOR, $sakuraGroup->seo->author);
        $this->assertSame(SeoRobots::IndexFollow->value, $sakuraGroup->seo->robots);

        $sakuraMedia = $sakuraGroup->getImageMedia();
        $this->assertNotNull($sakuraMedia);
        $this->assertSame(Gallery::MEDIA_COLLECTION, $sakuraMedia->collection_name);
        $this->assertSame('Rombongan peserta Renas Tour berfoto di bawah pohon sakura Jepang', $sakuraMedia->getCustomProperty('alt'));
        $this->assertSame(ltrim($sakuraMedia->getPathRelativeToRoot(), '/'), $sakuraGroup->seo->image);
        Storage::disk('public')->assertExists(ltrim($sakuraMedia->getPathRelativeToRoot(), '/'));

        $dubaiVideo = Gallery::query()
            ->with(['category.media', 'media', 'seo'])
            ->where('slug', 'sapaan-peserta-di-masjid-ikonik-dubai')
            ->firstOrFail();

        $dubaiVideoMedia = $dubaiVideo->getVideoMedia();
        $dubaiCoverMedia = $dubaiVideo->category->getCoverImageMedia();

        $this->assertSame(GalleryMediaType::Video, $dubaiVideo->media_type);
        $this->assertNotNull($dubaiVideoMedia);
        $this->assertNotNull($dubaiCoverMedia);
        $this->assertSame(Gallery::VIDEO_MEDIA_COLLECTION, $dubaiVideoMedia->collection_name);
        $this->assertSame('video/mp4', $dubaiVideoMedia->mime_type);
        $this->assertSame('Video rombongan Renas Tour di depan masjid ikonik Dubai', $dubaiVideoMedia->getCustomProperty('alt'));
        $this->assertSame(ltrim($dubaiCoverMedia->getPathRelativeToRoot(), '/'), $dubaiVideo->seo->image);
        $this->assertStringNotContainsString('.mp4', (string) $dubaiVideo->seo->image);
        Storage::disk('public')->assertExists(ltrim($dubaiVideoMedia->getPathRelativeToRoot(), '/'));

        $sakuraGroup->update(['title' => 'Judul Custom Dipertahankan']);
        $this->seed(GallerySeeder::class);

        $this->assertSame(23, Gallery::query()->count());
        $this->assertSame('Judul Custom Dipertahankan', $sakuraGroup->refresh()->title);
    }

    public function test_gallery_service_purge_all_removes_all_gallery_records_media_and_seo_without_touching_other_models(): void
    {
        $this->seed(GalleryCategorySeeder::class);
        $this->seed(GallerySeeder::class);

        $unrelatedTourCategory = TourCategory::factory()->create([
            'name' => 'Eropa',
            'slug' => 'eropa',
        ]);
        $unrelatedMedia = $unrelatedTourCategory
            ->addMedia(public_path('assets/images/singapore-hero.jpg'))
            ->preservingOriginal()
            ->toMediaCollection(TourCategory::SEO_IMAGE_MEDIA_COLLECTION, 'public');
        app(SeoService::class)->syncCategorySeoMedia($unrelatedTourCategory);

        $galleryMediaPaths = Media::query()
            ->whereIn('model_type', [Gallery::class, GalleryCategory::class])
            ->get()
            ->map(static fn (Media $media): string => ltrim($media->getPathRelativeToRoot(), '/'))
            ->all();

        $this->assertCount(27, $galleryMediaPaths);

        app(GalleryService::class)->purgeAll();

        $this->assertSame(0, Gallery::query()->count());
        $this->assertSame(0, GalleryCategory::query()->count());
        $this->assertSame(0, Media::query()->whereIn('model_type', [Gallery::class, GalleryCategory::class])->count());
        $this->assertSame(0, DB::table('seo')->whereIn('model_type', [Gallery::class, GalleryCategory::class])->count());

        foreach ($galleryMediaPaths as $mediaPath) {
            Storage::disk('public')->assertMissing($mediaPath);
        }

        $this->assertDatabaseHas(TourCategory::class, ['id' => $unrelatedTourCategory->id]);
        $this->assertDatabaseHas('media', ['id' => $unrelatedMedia->id]);
        $this->assertDatabaseHas('seo', ['model_type' => TourCategory::class, 'model_id' => $unrelatedTourCategory->id]);
        Storage::disk('public')->assertExists(ltrim($unrelatedMedia->getPathRelativeToRoot(), '/'));
    }

    public function test_gallery_seeder_uses_folder_names_as_categories_and_skips_empty_folders(): void
    {
        $tempRoot = storage_path('framework/testing/gallery-folder-'.uniqid());
        $emptyDir = $tempRoot.DIRECTORY_SEPARATOR.'New folder';
        $customDir = $tempRoot.DIRECTORY_SEPARATOR.'Korea Selatan';

        File::makeDirectory($emptyDir, 0755, true);
        File::makeDirectory($customDir, 0755, true);

        try {
            File::copy(
                public_path('assets/images/singapore-hero.jpg'),
                $customDir.DIRECTORY_SEPARATOR.'seoul-tower.jpg',
            );
            File::put(
                $customDir.DIRECTORY_SEPARATOR.'seoul-tower.mp4',
                "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08free",
            );

            app(GalleryService::class)->seedDefaultGalleries($tempRoot);

            $this->assertSame(1, GalleryCategory::query()->count());
            $category = GalleryCategory::query()->with(['media', 'seo'])->firstOrFail();
            $this->assertSame('Korea Selatan', $category->name);
            $this->assertSame('korea-selatan', $category->slug);
            $this->assertNotNull($category->getCoverImageMedia());
            $this->assertSame('Gallery Korea Selatan', $category->seo->title);

            $this->assertSame(2, Gallery::query()->count());
            $imageItem = Gallery::query()->with(['media', 'seo'])->where('media_type', GalleryMediaType::Image)->firstOrFail();
            $videoItem = Gallery::query()->with(['media', 'seo'])->where('media_type', GalleryMediaType::Video)->firstOrFail();

            $this->assertNotNull($imageItem->getImageMedia());
            $this->assertNotNull($videoItem->getVideoMedia());
            $this->assertNotSame($imageItem->slug, $videoItem->slug);
            $this->assertNotNull($videoItem->seo);
            $this->assertStringNotContainsString('.mp4', (string) $videoItem->seo->image);
        } finally {
            File::deleteDirectory($tempRoot);
        }
    }

    public function test_visitor_gallery_renders_dynamic_categories_active_photos_alt_text_and_seo_without_n_plus_one(): void
    {
        $this->seed(GallerySeeder::class);

        $dubaiCategory = GalleryCategory::query()->where('slug', 'dubai')->firstOrFail();
        Gallery::factory()->inactive()->create([
            'category_id' => $dubaiCategory->id,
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
        $response->assertSeeInOrder(['Semua', 'Dubai', 'Japan', 'Thailand', 'Tiongkok']);
        $response->assertSeeInOrder([
            'Desert Safari Gurun Pasir Dubai',
            'Sapaan Peserta di Masjid Ikonik Dubai',
            'Kebersamaan di Bawah Pohon Sakura Jepang',
            'Kunjungan Rombongan ke Wat Arun Bangkok',
            'Tangga Heaven Gate Gunung Tianmen Zhangjiajie',
            'Video Keceriaan Peserta di Chengdu Tiongkok',
        ]);
        $response->assertSee('class="gal-item wide"', false);
        $response->assertSee('gal-item--video', false);
        $response->assertSee('<span style="font-size: 0.8rem; opacity: 0.85;">Dubai</span>', false);
        $response->assertSee('<span style="font-size: 0.8rem; opacity: 0.85;">Japan</span>', false);
        $response->assertSee('<span style="font-size: 0.8rem; opacity: 0.85;">Thailand</span>', false);
        $response->assertSee('<span style="font-size: 0.8rem; opacity: 0.85;">Tiongkok</span>', false);
        $response->assertDontSee('<span style="font-size: 0.8rem; opacity: 0.85;">Bangkok, Thailand</span>', false);
        $response->assertSee('alt="Rombongan peserta Renas Tour di Desert Safari Dubai"', false);
        $response->assertSee('alt="Rombongan Renas Tour di tangga Heaven Gate Gunung Tianmen Zhangjiajie"', false);
        $response->assertDontSee('Foto Nonaktif Tersembunyi');

        $response->assertSee('<title>Gallery Perjalanan — Renas Tour</title>', false);
        $response->assertSee('property="og:image:alt" content="Rombongan peserta Renas Tour di Desert Safari Dubai"', false);
        $response->assertSee('name="twitter:image:alt" content="Rombongan peserta Renas Tour di Desert Safari Dubai"', false);
        $response->assertSee("rel=\"canonical\" href=\"http://{$mainDomain}/gallery\"", false);
        $response->assertSee('<script type="application/ld+json">', false);
        $response->assertSee('"@type":"ImageGallery"', false);
        $response->assertSee('"@type":"ImageObject"', false);
        $response->assertSee('"@type":"VideoObject"', false);
        $response->assertSee('"caption":"Rombongan peserta Renas Tour di Desert Safari Dubai"', false);
    }

    public function test_visitor_gallery_category_query_switches_active_filter_and_renders_category_seo(): void
    {
        $this->seed(GallerySeeder::class);

        $dubaiCategory = GalleryCategory::query()->with(['media', 'seo'])->where('slug', 'dubai')->firstOrFail();
        $dubaiCoverMedia = $dubaiCategory->getCoverImageMedia();
        $this->assertNotNull($dubaiCoverMedia);
        $dubaiCoverPath = ltrim($dubaiCoverMedia->getPathRelativeToRoot(), '/');

        $mainDomain = (string) config('app.domain');
        $response = $this->get("http://{$mainDomain}/gallery?cat=dubai");

        $response->assertOk();
        $response->assertSee('<title>Gallery Dubai — Renas Tour</title>', false);
        $response->assertSee('name="description" content="Dokumentasi petualangan Desert Safari, masjid ikonik, dan kebersamaan peserta Renas Tour di Dubai."', false);
        $response->assertSee('property="og:image" content="', false);
        $response->assertSee($dubaiCoverPath, false);
        $response->assertSee('property="og:image:alt" content="Gallery Perjalanan Dubai Renas Tour"', false);
        $response->assertSee('name="twitter:image:alt" content="Gallery Perjalanan Dubai Renas Tour"', false);
        $response->assertSee("rel=\"canonical\" href=\"http://{$mainDomain}/gallery?cat=dubai\"", false);
        $response->assertSee('"@type":"ImageGallery"', false);
        $response->assertSee('"@type":"ImageObject"', false);
        $response->assertSee('"@type":"VideoObject"', false);
        $response->assertSee('"caption":"Rombongan peserta Renas Tour di Desert Safari Dubai"', false);
        $response->assertDontSee('"caption":"Rombongan Renas Tour di tangga Heaven Gate Gunung Tianmen Zhangjiajie"', false);

        $galleryData = $response->viewData('gallery');
        $this->assertSame('dubai', $galleryData['active_category']);
        $this->assertSame($dubaiCategory->id, $galleryData['selected_category']?->id);
    }

    public function test_visitor_gallery_shows_empty_state_when_no_active_galleries_exist(): void
    {
        $category = GalleryCategory::factory()->create(['name' => 'Dubai', 'slug' => 'dubai']);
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
