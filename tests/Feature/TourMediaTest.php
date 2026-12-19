<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Tours\Pages\CreateTour;
use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\Pages\ListTours;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourPhoto;
use App\Models\User;
use App\Services\TourPhotoService;
use Database\Seeders\TourPhotoSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class TourMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        Storage::fake('public');
    }

    public function test_tour_photo_seeder_populates_static_photos_with_alt_and_syncs_seo_idempotently(): void
    {
        $this->seed(TourPhotoSeeder::class);
        $this->seed(TourPhotoSeeder::class);

        $this->assertSame(21, TourPhoto::query()->count());
        $this->assertSame(21, Media::query()->where('model_type', TourPhoto::class)->count());
        $this->assertSame(0, Media::query()->where('model_type', Tour::class)->count());
        $this->assertTrue(File::exists(public_path('assets/images/singapore-hero.jpg')));

        $singaporeTour = Tour::query()
            ->with(['photos.media', 'seo'])
            ->where('code', 'RNS-SG-001')
            ->firstOrFail();

        $photos = $singaporeTour->photos;
        $this->assertCount(4, $photos);
        $this->assertSame([1, 2, 3, 4], $photos->pluck('sequence')->all());
        $this->assertSame([
            'Marina Bay Sands Singapura',
            'Jewel Changi Rain Vortex',
            'Peserta Renas Tour',
            'Wisata Asia Tenggara',
        ], $photos->pluck('alt')->all());

        $this->assertSame([
            'Marina Bay Sands Singapura',
            'Jewel Changi Rain Vortex',
            'Peserta Renas Tour',
            'Wisata Asia Tenggara',
        ], $photos->map(static fn (TourPhoto $photo): string => (string) $photo->getPhotoMedia()?->getCustomProperty('alt'))->all());

        $primaryMedia = $photos->first()?->getPhotoMedia();
        $this->assertNotNull($primaryMedia);

        $primaryPhotoPath = ltrim($primaryMedia->getPathRelativeToRoot(), '/');
        $this->assertSame($primaryPhotoPath, $singaporeTour->seo->image);
        Storage::disk('public')->assertExists($primaryPhotoPath);
    }

    public function test_create_tour_uploads_multiple_photos_via_filament_spatie_media_and_renders_alt_and_seo_on_visitor_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $category = TourCategory::factory()->create(['name' => 'Japan', 'slug' => 'japan']);
        $this->actingAs($admin);

        $undoRepeaterFake = Repeater::fake();

        try {
            $firstUpload = UploadedFile::fake()->image('tokyo-tower.jpg', 1200, 800);
            $secondUpload = UploadedFile::fake()->image('mount-fuji.jpg', 1200, 800);

            Livewire::test(CreateTour::class)
                ->callAction(TestAction::make('add')->schemaComponent('photos'))
                ->callAction(TestAction::make('add')->schemaComponent('photos'))
                ->fillForm([
                    'category_id' => $category->id,
                    'code' => 'RNS-JP-501',
                    'name' => 'Tokyo Fuji Discovery 5H4M',
                    'slug' => 'tokyo-fuji-discovery-5h4m',
                    'place_from' => 'Jakarta',
                    'place_to' => 'Tokyo & Mount Fuji, Japan',
                    'description' => 'Jelajahi Tokyo dan Gunung Fuji bersama Renas Tour.',
                    'is_active' => true,
                    'date_from' => '2027-04-05',
                    'date_to' => '2027-04-09',
                    'day' => 5,
                    'night' => 4,
                    'price_adult' => 19500000,
                    'price_child' => 17500000,
                    'photos.0.image' => $firstUpload,
                    'photos.0.alt' => 'Menara Tokyo di Senja Hari',
                    'photos.1.image' => $secondUpload,
                    'photos.1.alt' => 'Pemandangan Gunung Fuji dari Kawaguchiko',
                ])
                ->call('create')
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $tour = Tour::query()->with(['photos.media', 'seo'])->where('code', 'RNS-JP-501')->firstOrFail();
        $photos = $tour->photos;

        $this->assertCount(2, $photos);
        $this->assertSame(1, $photos[0]->sequence);
        $this->assertSame(2, $photos[1]->sequence);
        $this->assertSame($admin->id, $photos[0]->create_by);
        $this->assertSame($admin->id, $photos[1]->create_by);
        $this->assertSame('Menara Tokyo di Senja Hari', $photos[0]->alt);
        $this->assertSame('Pemandangan Gunung Fuji dari Kawaguchiko', $photos[1]->alt);

        $firstMedia = $photos[0]->getPhotoMedia();
        $secondMedia = $photos[1]->getPhotoMedia();
        $this->assertNotNull($firstMedia);
        $this->assertNotNull($secondMedia);
        $this->assertSame('Menara Tokyo di Senja Hari', $firstMedia->getCustomProperty('alt'));
        $this->assertSame('Pemandangan Gunung Fuji dari Kawaguchiko', $secondMedia->getCustomProperty('alt'));

        $firstMediaPath = ltrim($firstMedia->getPathRelativeToRoot(), '/');
        $this->assertSame($firstMediaPath, $tour->seo->image);
        Storage::disk('public')->assertExists($firstMediaPath);

        Livewire::test(ListTours::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$tour]);

        $mainDomain = (string) config('app.domain');

        $toursResponse = $this->get("http://{$mainDomain}/tours");
        $toursResponse->assertOk();
        $toursResponse->assertSee($firstMedia->getUrl(), false);
        $toursResponse->assertSee('alt="Menara Tokyo di Senja Hari"', false);

        $detailResponse = $this->get("http://{$mainDomain}/tour-detail/{$tour->slug}");
        $detailResponse->assertOk();
        $detailResponse->assertSee($firstMedia->getUrl(), false);
        $detailResponse->assertSee($secondMedia->getUrl(), false);
        $detailResponse->assertSee('alt="Menara Tokyo di Senja Hari"', false);
        $detailResponse->assertSee('alt="Pemandangan Gunung Fuji dari Kawaguchiko"', false);
        $detailResponse->assertSee('property="og:image" content="', false);
        $detailResponse->assertSee($firstMediaPath, false);
        $detailResponse->assertSee('property="og:image:alt" content="Menara Tokyo di Senja Hari"', false);
        $detailResponse->assertSee('name="twitter:image:alt" content="Menara Tokyo di Senja Hari"', false);
        $detailResponse->assertSee('<script type="application/ld+json">', false);
        $detailResponse->assertSee('"@type":"TouristTrip"', false);
        $detailResponse->assertSee('"@type":"ImageObject"', false);
        $detailResponse->assertSee('"caption":"Menara Tokyo di Senja Hari"', false);
        $detailResponse->assertSee('"caption":"Pemandangan Gunung Fuji dari Kawaguchiko"', false);
    }

    public function test_edit_tour_can_reorder_update_alt_delete_and_add_photos_while_syncing_seo_and_cleaning_up_on_tour_delete(): void
    {
        $employee = User::factory()->employee()->create();
        $tour = Tour::factory()->create();

        app(TourPhotoService::class)->seedPhotosForTour($tour, [
            ['asset_path' => 'assets/images/singapore-hero.jpg', 'alt' => 'Foto Pertama Lama'],
            ['asset_path' => 'assets/images/singapore-jewel.jpg', 'alt' => 'Foto Kedua Lama'],
        ]);

        $initialPhotos = $tour->fresh('photos.media')->photos;
        $removedPhotoId = (int) $initialPhotos[0]->id;
        $removedMedia = $initialPhotos[0]->getPhotoMedia();
        $this->assertNotNull($removedMedia);
        $removedMediaId = (int) $removedMedia->id;
        $removedMediaPath = ltrim($removedMedia->getPathRelativeToRoot(), '/');

        $keptPhotoId = (int) $initialPhotos[1]->id;
        $keptMedia = $initialPhotos[1]->getPhotoMedia();
        $this->assertNotNull($keptMedia);
        $keptMediaId = (int) $keptMedia->id;

        $this->actingAs($employee);
        $undoRepeaterFake = Repeater::fake();

        try {
            $thirdUpload = UploadedFile::fake()->image('sentosa.jpg', 1200, 800);

            $component = Livewire::test(EditTour::class, ['record' => $tour->id])
                ->assertOk();

            /** @var array<string, mixed> $initialHydratedPhotos */
            $initialHydratedPhotos = $component->get('data.photos');
            $initialKeys = array_keys($initialHydratedPhotos);
            $this->assertCount(2, $initialKeys);
            [$firstKey, $secondKey] = $initialKeys;

            $component
                ->callAction(
                    TestAction::make('reorder')->schemaComponent('photos'),
                    arguments: ['items' => [$secondKey, $firstKey]],
                )
                ->callAction(
                    TestAction::make('delete')->schemaComponent('photos'),
                    arguments: ['item' => $firstKey],
                )
                ->callAction(TestAction::make('add')->schemaComponent('photos'));

            /** @var array<string, mixed> $hydratedPhotos */
            $hydratedPhotos = $component->get('data.photos');
            $photoKeys = array_keys($hydratedPhotos);
            $this->assertCount(2, $photoKeys);

            [$keptKey, $addedKey] = $photoKeys;

            $component
                ->fillForm([
                    "photos.{$keptKey}.alt" => 'Jewel Changi Rain Vortex Terbaru',
                    "photos.{$addedKey}.image" => $thirdUpload,
                    "photos.{$addedKey}.alt" => 'Pantai Siloso Sentosa Island',
                ])
                ->call('save')
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $tour->refresh()->load(['photos.media', 'seo']);
        $updatedPhotos = $tour->photos;

        $this->assertCount(2, $updatedPhotos);
        $this->assertDatabaseMissing('tour_photos', ['id' => $removedPhotoId]);
        $this->assertDatabaseMissing('media', ['id' => $removedMediaId]);
        Storage::disk('public')->assertMissing($removedMediaPath);

        $this->assertSame($keptPhotoId, (int) $updatedPhotos[0]->id);
        $this->assertSame(1, $updatedPhotos[0]->sequence);
        $this->assertSame('Jewel Changi Rain Vortex Terbaru', $updatedPhotos[0]->alt);
        $this->assertSame($employee->id, $updatedPhotos[0]->update_by);
        $this->assertSame($keptMediaId, (int) $updatedPhotos[0]->getPhotoMedia()?->id);
        $this->assertSame('Jewel Changi Rain Vortex Terbaru', $updatedPhotos[0]->getPhotoMedia()?->getCustomProperty('alt'));

        $this->assertSame(2, $updatedPhotos[1]->sequence);
        $this->assertSame('Pantai Siloso Sentosa Island', $updatedPhotos[1]->alt);
        $this->assertSame($employee->id, $updatedPhotos[1]->create_by);
        $addedMedia = $updatedPhotos[1]->getPhotoMedia();
        $this->assertNotNull($addedMedia);
        $this->assertSame('Pantai Siloso Sentosa Island', $addedMedia->getCustomProperty('alt'));

        $keptMediaPath = ltrim((string) $updatedPhotos[0]->getPhotoMedia()?->getPathRelativeToRoot(), '/');
        $addedMediaPath = ltrim($addedMedia->getPathRelativeToRoot(), '/');
        $this->assertSame($keptMediaPath, $tour->seo->image);

        $remainingPhotoIds = $updatedPhotos->pluck('id')->all();
        $tour->delete();

        foreach ($remainingPhotoIds as $remainingPhotoId) {
            $this->assertDatabaseMissing('tour_photos', ['id' => $remainingPhotoId]);
            $this->assertDatabaseMissing('media', [
                'model_type' => TourPhoto::class,
                'model_id' => $remainingPhotoId,
            ]);
        }

        Storage::disk('public')->assertMissing($keptMediaPath);
        Storage::disk('public')->assertMissing($addedMediaPath);
    }

    public function test_tour_photo_alt_text_is_required_when_uploading_a_photo(): void
    {
        $admin = User::factory()->admin()->create();
        $category = TourCategory::factory()->create();
        $this->actingAs($admin);

        $undoRepeaterFake = Repeater::fake();

        try {
            $photoUpload = UploadedFile::fake()->image('no-alt.jpg', 1200, 800);

            Livewire::test(CreateTour::class)
                ->callAction(TestAction::make('add')->schemaComponent('photos'))
                ->fillForm([
                    'category_id' => $category->id,
                    'code' => 'RNS-ALT-001',
                    'name' => 'Tour Tanpa Alt Foto',
                    'slug' => 'tour-tanpa-alt-foto',
                    'place_from' => 'Jakarta',
                    'place_to' => 'Singapore',
                    'is_active' => true,
                    'photos.0.image' => $photoUpload,
                    'photos.0.alt' => '',
                ])
                ->call('create')
                ->assertHasFormErrors(['photos.0.alt' => 'required'])
                ->assertNotNotified();
        } finally {
            $undoRepeaterFake();
        }
    }
}
