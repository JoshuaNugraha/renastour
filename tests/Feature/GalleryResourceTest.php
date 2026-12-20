<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\GalleryMediaType;
use App\Enums\NavigationGroup;
use App\Enums\SeoRobots;
use App\Filament\Resources\Galleries\GalleryResource;
use App\Filament\Resources\Galleries\Pages\CreateGallery;
use App\Filament\Resources\Galleries\Pages\EditGallery;
use App\Filament\Resources\Galleries\Pages\ListGalleries;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use App\Models\User;
use App\Policies\GalleryPolicy;
use App\Services\SeoService;
use Database\Seeders\GallerySeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GalleryResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        Storage::fake('public');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function backofficeRoleProvider(): array
    {
        return [
            'super admin role' => ['super_admin'],
            'admin role' => ['admin'],
            'employee role' => ['employee'],
        ];
    }

    public function test_gallery_policy_allows_backoffice_roles_and_denies_unassigned_users(): void
    {
        $policy = new GalleryPolicy;
        $gallery = Gallery::factory()->create();

        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $unassignedUser = User::factory()->create();

        foreach ([$superAdmin, $admin, $employee] as $backofficeUser) {
            $this->assertTrue($policy->viewAny($backofficeUser));
            $this->assertTrue($policy->view($backofficeUser, $gallery));
            $this->assertTrue($policy->create($backofficeUser));
            $this->assertTrue($policy->update($backofficeUser, $gallery));
            $this->assertTrue($policy->delete($backofficeUser, $gallery));
            $this->assertTrue($policy->deleteAny($backofficeUser));
            $this->assertFalse($policy->restore($backofficeUser, $gallery));
            $this->assertFalse($policy->forceDelete($backofficeUser, $gallery));
        }

        $this->assertFalse($policy->viewAny($unassignedUser));
        $this->assertFalse($policy->view($unassignedUser, $gallery));
        $this->assertFalse($policy->create($unassignedUser));
        $this->assertFalse($policy->update($unassignedUser, $gallery));
        $this->assertFalse($policy->delete($unassignedUser, $gallery));
        $this->assertFalse($policy->deleteAny($unassignedUser));
    }

    public function test_guest_is_redirected_to_admin_login_when_visiting_galleries(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $gallery = Gallery::factory()->create();

        $this->get("http://{$adminDomain}/galleries")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/galleries/create")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/galleries/{$gallery->id}/edit")
            ->assertRedirect("http://{$adminDomain}/login");
    }

    public function test_user_without_role_receives_forbidden_for_galleries(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $userWithoutRole = User::factory()->create();
        $gallery = Gallery::factory()->create();

        $this->actingAs($userWithoutRole);

        $this->assertFalse(GalleryResource::canAccess());
        $this->get("http://{$adminDomain}/galleries")->assertForbidden();
        $this->get("http://{$adminDomain}/galleries/create")->assertForbidden();
        $this->get("http://{$adminDomain}/galleries/{$gallery->id}/edit")->assertForbidden();

        Livewire::test(ListGalleries::class)->assertForbidden();
        Livewire::test(CreateGallery::class)->assertForbidden();
        Livewire::test(EditGallery::class, ['record' => $gallery->id])->assertForbidden();
    }

    #[DataProvider('backofficeRoleProvider')]
    public function test_all_backoffice_roles_can_crud_galleries_with_filament_spatie_and_automatic_seo(string $roleState): void
    {
        $this->seed(GallerySeeder::class);

        $adminDomain = (string) config('app.admin_domain');
        $user = $this->createUserForRole($roleState);
        $this->actingAs($user);

        $this->assertSame(NavigationGroup::Galleries, GalleryResource::getNavigationGroup());
        $this->assertSame('Gallery', GalleryResource::getNavigationLabel());
        $this->assertSame(2, GalleryResource::getNavigationSort());

        $this->get("http://{$adminDomain}/galleries")
            ->assertOk()
            ->assertSee('Galleries', false)
            ->assertSee('Gallery Categories', false)
            ->assertSee('Gallery', false)
            ->assertSeeLivewire(ListGalleries::class);

        $koreaCategory = GalleryCategory::factory()->create([
            'name' => 'Korea',
            'slug' => 'korea',
            'image_alt' => null,
        ]);

        $uploadedPhoto = UploadedFile::fake()->image('seoul-namsan.jpg', 1200, 800);

        Livewire::test(CreateGallery::class)
            ->assertOk()
            ->assertSchemaComponentDoesNotExist('location')
            ->assertSchemaComponentDoesNotExist('seo.title')
            ->assertSchemaComponentDoesNotExist('seo.description')
            ->fillForm([
                'category_id' => $koreaCategory->id,
                'sequence' => 9,
                'title' => 'Senja Namsan Seoul Tower',
                'slug' => 'senja-namsan-seoul-tower',
                'is_wide' => true,
                'is_active' => true,
                'description' => 'Pemandangan kota Seoul saat senja dari Namsan Tower.',
                'image' => $uploadedPhoto,
                'alt' => 'Pemandangan Senja Namsan Seoul Tower Korea',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect(GalleryResource::getUrl('index'));

        $createdGallery = Gallery::query()
            ->with(['category.seo', 'media', 'seo'])
            ->where('slug', 'senja-namsan-seoul-tower')
            ->firstOrFail();

        $imageMedia = $createdGallery->getImageMedia();
        $this->assertNotNull($imageMedia);
        $imageMediaPath = ltrim($imageMedia->getPathRelativeToRoot(), '/');

        $this->assertSame($koreaCategory->id, $createdGallery->category_id);
        $this->assertSame($user->id, $createdGallery->create_by);
        $this->assertNull($createdGallery->update_by);
        $this->assertTrue($createdGallery->is_wide);
        $this->assertTrue($createdGallery->is_active);
        $this->assertSame('Pemandangan Senja Namsan Seoul Tower Korea', $createdGallery->alt);
        $this->assertSame('Pemandangan Senja Namsan Seoul Tower Korea', $imageMedia->getCustomProperty('alt'));
        $this->assertSame('Pemandangan Senja Namsan Seoul Tower Korea', $imageMedia->name);

        $this->assertSame('Senja Namsan Seoul Tower', $createdGallery->seo->title);
        $this->assertSame('Pemandangan kota Seoul saat senja dari Namsan Tower.', $createdGallery->seo->description);
        $this->assertSame(SeoService::DEFAULT_AUTHOR, $createdGallery->seo->author);
        $this->assertSame(SeoRobots::IndexFollow->value, $createdGallery->seo->robots);
        $this->assertSame($imageMediaPath, $createdGallery->seo->image);
        $this->assertSame(route('visitor.gallery', ['cat' => 'korea']), $createdGallery->seo->getAttributes()['canonical_url']);
        Storage::disk('public')->assertExists($imageMediaPath);

        $koreaCategory->refresh()->load('seo');
        $this->assertSame($imageMediaPath, $koreaCategory->seo->image);

        $replacementPhoto = UploadedFile::fake()->image('busan-beach.jpg', 1200, 800);

        Livewire::test(EditGallery::class, ['record' => $createdGallery->id])
            ->assertOk()
            ->assertSchemaComponentDoesNotExist('location')
            ->assertSchemaComponentDoesNotExist('seo.title')
            ->assertSchemaComponentDoesNotExist('seo.description')
            ->fillForm([
                'title' => 'Pantai Haeundae Busan',
                'description' => 'Panorama pantai Haeundae Busan di pagi hari.',
                'image' => [$replacementPhoto],
                'alt' => 'Pantai Haeundae Busan Korea Selatan',
                'is_wide' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdGallery->refresh()->load(['media', 'seo']);
        $replacementMedia = $createdGallery->getImageMedia();
        $this->assertNotNull($replacementMedia);
        $replacementPath = ltrim($replacementMedia->getPathRelativeToRoot(), '/');

        $this->assertSame('Pantai Haeundae Busan', $createdGallery->title);
        $this->assertSame($user->id, $createdGallery->update_by);
        $this->assertFalse($createdGallery->is_wide);
        $this->assertSame('Pantai Haeundae Busan', $createdGallery->seo->title);
        $this->assertSame('Panorama pantai Haeundae Busan di pagi hari.', $createdGallery->seo->description);
        $this->assertSame($replacementPath, $createdGallery->seo->image);
        $this->assertSame('Pantai Haeundae Busan Korea Selatan', $replacementMedia->getCustomProperty('alt'));
        $this->assertDatabaseMissing('media', ['id' => $imageMedia->id]);
        Storage::disk('public')->assertMissing($imageMediaPath);
        Storage::disk('public')->assertExists($replacementPath);

        Livewire::test(ListGalleries::class)
            ->callAction(TestAction::make('deactivate')->table($createdGallery))
            ->assertNotified();

        $this->assertFalse($createdGallery->refresh()->is_active);

        Livewire::test(ListGalleries::class)
            ->callAction(TestAction::make('activate')->table($createdGallery))
            ->assertNotified();

        $this->assertTrue($createdGallery->refresh()->is_active);

        $galleryId = $createdGallery->id;

        Livewire::test(ListGalleries::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($createdGallery))
            ->assertNotified();

        $this->assertDatabaseMissing(Gallery::class, ['id' => $galleryId]);
        $this->assertDatabaseMissing('seo', ['model_type' => Gallery::class, 'model_id' => $galleryId]);
        $this->assertDatabaseMissing('media', ['id' => $replacementMedia->id]);
        Storage::disk('public')->assertMissing($replacementPath);
    }

    public function test_create_gallery_validates_required_fields_including_image_and_alt_text(): void
    {
        $employee = User::factory()->employee()->create();
        $category = GalleryCategory::factory()->create();
        Gallery::factory()->create([
            'category_id' => $category->id,
            'slug' => 'existing-gallery-slug',
        ]);

        $this->actingAs($employee);

        Livewire::test(CreateGallery::class)
            ->fillForm([
                'category_id' => null,
                'media_type' => GalleryMediaType::Image->value,
                'title' => '',
                'slug' => '',
                'image' => [],
                'alt' => '',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'category_id' => 'required',
                'title' => 'required',
                'slug' => 'required',
                'image' => 'required',
                'alt' => 'required',
            ])
            ->assertNotNotified();

        Livewire::test(CreateGallery::class)
            ->fillForm([
                'category_id' => $category->id,
                'media_type' => GalleryMediaType::Video->value,
                'title' => 'Video Tanpa File',
                'slug' => 'video-tanpa-file',
                'video' => [],
                'image' => [],
                'alt' => 'Alt Video',
            ])
            ->call('create')
            ->assertHasFormErrors(['video' => 'required'])
            ->assertHasNoFormErrors(['image'])
            ->assertNotNotified();

        $invalidVideoFile = UploadedFile::fake()->create('not-a-video.pdf', 100, 'application/pdf');

        Livewire::test(CreateGallery::class)
            ->fillForm([
                'category_id' => $category->id,
                'media_type' => GalleryMediaType::Video->value,
                'title' => 'Video Format Salah',
                'slug' => 'video-format-salah',
                'video' => $invalidVideoFile,
                'alt' => 'Alt Video Invalid',
            ])
            ->call('create')
            ->assertHasFormErrors(['video'])
            ->assertNotNotified();

        $this->assertDatabaseMissing(Gallery::class, ['slug' => 'video-format-salah']);

        $validImage = UploadedFile::fake()->image('dup-slug.jpg', 800, 600);

        Livewire::test(CreateGallery::class)
            ->fillForm([
                'category_id' => $category->id,
                'media_type' => GalleryMediaType::Image->value,
                'title' => 'Duplikat Slug Gallery',
                'slug' => 'existing-gallery-slug',
                'image' => $validImage,
                'alt' => 'Alt Valid',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique'])
            ->assertNotNotified();
    }

    public function test_admin_can_upload_video_with_optional_poster_sync_seo_and_clear_video_when_switched_to_image(): void
    {
        $admin = User::factory()->admin()->create();
        $category = GalleryCategory::factory()->create([
            'name' => 'Singapore',
            'slug' => 'singapore',
        ]);
        $this->actingAs($admin);

        $videoFile = $this->createFakeMp4File('singapore-highlight.mp4');
        $posterFile = UploadedFile::fake()->image('singapore-poster.jpg', 1200, 675);

        Livewire::test(CreateGallery::class)
            ->fillForm([
                'category_id' => $category->id,
                'media_type' => GalleryMediaType::Video->value,
                'sequence' => 10,
                'title' => 'Highlight Perjalanan Singapura',
                'slug' => 'highlight-perjalanan-singapura',
                'is_wide' => true,
                'is_active' => true,
                'description' => 'Cuplikan video keseruan peserta Renas Tour di Marina Bay dan Jewel Changi.',
                'video' => $videoFile,
                'image' => $posterFile,
                'alt' => 'Video Highlight Wisata Singapura Renas Tour',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect(GalleryResource::getUrl('index'));

        $videoGallery = Gallery::query()
            ->with(['media', 'seo'])
            ->where('slug', 'highlight-perjalanan-singapura')
            ->firstOrFail();

        $videoMedia = $videoGallery->getVideoMedia();
        $posterMedia = $videoGallery->getImageMedia();

        $this->assertTrue($videoGallery->isVideo());
        $this->assertNotNull($videoMedia);
        $this->assertNotNull($posterMedia);
        $this->assertSame('video/mp4', $videoMedia->mime_type);
        $this->assertSame('Video Highlight Wisata Singapura Renas Tour', $videoMedia->getCustomProperty('alt'));
        $this->assertSame('Video Highlight Wisata Singapura Renas Tour', $posterMedia->getCustomProperty('alt'));

        $videoPath = ltrim($videoMedia->getPathRelativeToRoot(), '/');
        $posterPath = ltrim($posterMedia->getPathRelativeToRoot(), '/');

        $this->assertSame('Highlight Perjalanan Singapura', $videoGallery->seo->title);
        $this->assertSame($posterPath, $videoGallery->seo->image);
        Storage::disk('public')->assertExists($videoPath);
        Storage::disk('public')->assertExists($posterPath);

        $videoWithoutPoster = $this->createFakeMp4File('thailand-clip.mp4');

        Livewire::test(CreateGallery::class)
            ->fillForm([
                'category_id' => $category->id,
                'media_type' => GalleryMediaType::Video->value,
                'sequence' => 11,
                'title' => 'Clip Tanpa Poster',
                'slug' => 'clip-tanpa-poster',
                'video' => $videoWithoutPoster,
                'alt' => 'Clip Video Tanpa Poster',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $noPosterGallery = Gallery::query()->with(['media', 'seo'])->where('slug', 'clip-tanpa-poster')->firstOrFail();
        $this->assertTrue($noPosterGallery->isVideo());
        $this->assertNotNull($noPosterGallery->getVideoMedia());
        $this->assertNull($noPosterGallery->getImageMedia());
        $this->assertNotNull($noPosterGallery->seo->image);
        $this->assertStringNotContainsString('.mp4', (string) $noPosterGallery->seo->image);

        Livewire::test(ListGalleries::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$videoGallery, $noPosterGallery])
            ->filterTable('media_type', GalleryMediaType::Video->value)
            ->assertCanSeeTableRecords([$videoGallery, $noPosterGallery]);

        Livewire::test(EditGallery::class, ['record' => $videoGallery->id])
            ->fillForm([
                'media_type' => GalleryMediaType::Image->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $videoGallery->refresh()->load('media');
        $this->assertTrue($videoGallery->isImage());
        $this->assertNull($videoGallery->getVideoMedia());
        $this->assertNotNull($videoGallery->getImageMedia());
        Storage::disk('public')->assertMissing($videoPath);
    }

    private function createFakeMp4File(string $fileName): UploadedFile
    {
        $minimalMp4Content = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08free";

        return UploadedFile::fake()
            ->createWithContent($fileName, $minimalMp4Content)
            ->mimeType('video/mp4');
    }

    private function createUserForRole(string $roleState): User
    {
        return match ($roleState) {
            'super_admin' => User::factory()->superAdmin()->create(),
            'admin' => User::factory()->admin()->create(),
            default => User::factory()->employee()->create(),
        };
    }
}
