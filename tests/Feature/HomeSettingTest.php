<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AvatarTone;
use App\Enums\EduIcon;
use App\Enums\PageKey;
use App\Enums\SeoRobots;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Models\HomeHero;
use App\Models\Page;
use App\Models\TourCategory;
use App\Models\User;
use App\Services\HomeSettingService;
use App\Services\SeoService;
use Database\Seeders\HomeEduBandSeeder;
use Database\Seeders\HomeHeroSeeder;
use Database\Seeders\HomePageSeeder;
use Database\Seeders\HomeTestimonySeeder;
use Database\Seeders\TourCategorySeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class HomeSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        Storage::fake('public');
    }

    public function test_tour_category_seeder_is_idempotent_and_model_tracks_slug_and_audit_users(): void
    {
        $this->seed(TourCategorySeeder::class);
        $this->seed(TourCategorySeeder::class);

        $slugs = TourCategory::query()->orderBy('slug')->pluck('slug')->all();
        $this->assertSame(['singapore', 'thailand', 'vietnam'], $slugs);

        $creator = User::factory()->superAdmin()->create();
        $this->actingAs($creator);

        $category = TourCategory::query()->create(['name' => 'South Korea']);
        $this->assertSame('south-korea', $category->slug);
        $this->assertSame($creator->id, $category->create_by);
    }

    public function test_home_page_seeder_seeds_heroes_spatie_media_seo_and_portal_categories_without_overwriting_edits(): void
    {
        $this->seed(TourCategorySeeder::class);
        $this->seed(HomePageSeeder::class);

        $homePage = Page::query()->where('page', PageKey::Home)->firstOrFail();
        $content = $homePage->content;
        $heroes = $homePage->homeHeroes()->with(['media', 'seo'])->get();

        $this->assertSame(1, Page::query()->where('page', PageKey::Home)->count());
        $this->assertCount(3, $heroes);
        $this->assertCount(3, $content['portal_categories']);
        $this->assertSame(3, Media::query()->where('model_type', HomeHero::class)->count());
        $this->assertSame(3, DB::table('seo')->where('model_type', HomeHero::class)->count());
        $this->assertTrue(File::exists(public_path('assets/images/singapore-hero.jpg')));

        foreach ($heroes as $index => $hero) {
            $expectedHero = HomeSettingService::DEFAULT_HEROES[$index];
            $media = $hero->getHeroMedia();

            $this->assertNotNull($media);
            $this->assertSame($expectedHero['title'], $hero->title);
            $this->assertSame($expectedHero['image_alt'], $media->getCustomProperty('alt'));
            $mediaPath = ltrim($media->getPathRelativeToRoot(), '/');
            Storage::disk('public')->assertExists($mediaPath);

            $this->assertSame($expectedHero['title'], $hero->seo->title);
            $this->assertSame(SeoService::DEFAULT_AUTHOR, $hero->seo->author);
            $this->assertSame(SeoRobots::IndexFollow->value, $hero->seo->robots);
            $this->assertSame($mediaPath, $hero->seo->image);
            $this->assertSame(route('visitor.home'), $hero->seo->getAttributes()['canonical_url']);
        }

        $firstHero = $heroes->first();
        $firstHero->update(['title' => 'Hero Custom Dipertahankan']);
        $homePage->update([
            'content' => [
                'portal_categories' => [null, null, null],
            ],
        ]);

        $this->seed(HomePageSeeder::class);

        $homePage->refresh();
        $this->assertSame(3, HomeHero::query()->count());
        $this->assertSame('Hero Custom Dipertahankan', $firstHero->refresh()->title);
        $this->assertSame('Hero Custom Dipertahankan', $firstHero->seo->title);
        $this->assertSame([null, null, null], $homePage->content['portal_categories']);
    }

    public function test_edit_setting_configures_hero_repeater_as_reorderable_and_portal_repeater_as_fixed_three_slots(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $homePage = Page::factory()->home()->create();

        $this->actingAs($superAdmin);

        $component = Livewire::test(EditSetting::class, ['record' => $homePage->id])
            ->assertOk();

        $schema = $component->instance()->getSchema('form');
        $heroesRepeater = $schema->getFlatComponents(withHidden: true)['homeHeroes'] ?? null;
        $portalRepeater = $schema->getFlatComponents(withHidden: true)['portal_items'] ?? null;

        $this->assertInstanceOf(Repeater::class, $heroesRepeater);
        $this->assertTrue($heroesRepeater->isAddable());
        $this->assertTrue($heroesRepeater->isDeletable());
        $this->assertTrue($heroesRepeater->isReorderable());
        $this->assertTrue($heroesRepeater->isReorderableWithDragAndDrop());

        $flatComponents = $schema->getFlatComponents(withHidden: true);
        $this->assertArrayNotHasKey('homeHeroes.primary_button_label', $flatComponents);
        $this->assertArrayNotHasKey('homeHeroes.primary_button_url', $flatComponents);
        $this->assertArrayNotHasKey('homeHeroes.secondary_button_label', $flatComponents);
        $this->assertArrayNotHasKey('homeHeroes.secondary_button_url', $flatComponents);

        $this->assertInstanceOf(Repeater::class, $portalRepeater);
        $this->assertFalse($portalRepeater->isAddable());
        $this->assertFalse($portalRepeater->isDeletable());
        $this->assertFalse($portalRepeater->isReorderable());
        $this->assertSame(3, $portalRepeater->getMinItems());
        $this->assertSame(3, $portalRepeater->getMaxItems());
    }

    public function test_super_admin_can_add_edit_reorder_and_delete_home_heroes_with_spatie_media_and_auto_seo(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $homePage = Page::factory()->home()->create([
            'content' => [
                'portal_categories' => [null, null, null],
            ],
        ]);

        $firstHero = HomeHero::factory()->create([
            'page_id' => $homePage->id,
            'sequence' => 1,
            'title' => 'Hero Pertama',
            'kicker' => 'Kicker 1',
            'caption' => 'Caption 1',
            'image_alt' => 'Alt 1',
            'primary_button_label' => 'Lihat',
            'primary_button_url' => '/tours',
        ]);
        $firstHeroMedia = $firstHero
            ->addMedia(public_path('assets/images/singapore-hero.jpg'))
            ->preservingOriginal()
            ->toMediaCollection(HomeHero::MEDIA_COLLECTION, 'public');
        $firstMediaPath = ltrim($firstHeroMedia->getPathRelativeToRoot(), '/');

        $secondHero = HomeHero::factory()->create([
            'page_id' => $homePage->id,
            'sequence' => 2,
            'title' => 'Hero Kedua',
            'kicker' => 'Kicker 2',
            'caption' => 'Caption 2',
            'image_alt' => 'Alt 2',
        ]);
        $secondHeroMedia = $secondHero
            ->addMedia(public_path('assets/images/thailand-hero.jpg'))
            ->preservingOriginal()
            ->toMediaCollection(HomeHero::MEDIA_COLLECTION, 'public');
        $secondMediaPath = ltrim($secondHeroMedia->getPathRelativeToRoot(), '/');

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            $newUpload = UploadedFile::fake()->image('third-hero.jpg', 1200, 600);

            $component = Livewire::test(EditSetting::class, ['record' => $homePage->id])
                ->assertOk();

            /** @var array<string, mixed> $initialHeroes */
            $initialHeroes = $component->get('data.homeHeroes');
            $initialKeys = array_keys($initialHeroes);
            $this->assertCount(2, $initialKeys);
            [$firstKey, $secondKey] = $initialKeys;

            $component
                ->callAction(
                    TestAction::make('reorder')->schemaComponent('homeHeroes'),
                    arguments: ['items' => [$secondKey, $firstKey]],
                )
                ->callAction(
                    TestAction::make('delete')->schemaComponent('homeHeroes'),
                    arguments: ['item' => $firstKey],
                )
                ->callAction(TestAction::make('add')->schemaComponent('homeHeroes'));

            /** @var array<string, mixed> $hydratedHeroes */
            $hydratedHeroes = $component->get('data.homeHeroes');
            $heroKeys = array_keys($hydratedHeroes);
            $this->assertCount(2, $heroKeys);

            [$reorderedSecondKey, $addedThirdKey] = $heroKeys;

            $component
                ->fillForm([
                    "homeHeroes.{$reorderedSecondKey}.title" => 'Hero Kedua (Diedit)',
                    "homeHeroes.{$reorderedSecondKey}.kicker" => 'Promo Baru',
                    "homeHeroes.{$reorderedSecondKey}.caption" => 'Deskripsi hero kedua diperbarui untuk SEO otomatis.',
                    "homeHeroes.{$reorderedSecondKey}.image_alt" => 'Alt Kedua Diperbarui',
                    "homeHeroes.{$addedThirdKey}.image" => $newUpload,
                    "homeHeroes.{$addedThirdKey}.title" => 'Hero Ketiga (Baru)',
                    "homeHeroes.{$addedThirdKey}.caption" => 'Petualangan baru di Asia bersama keluarga.',
                    "homeHeroes.{$addedThirdKey}.image_alt" => 'Panorama Hero Ketiga',
                ])
                ->call('save')
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $savedHeroes = HomeHero::query()
            ->with(['media', 'seo'])
            ->where('page_id', $homePage->id)
            ->orderBy('sequence')
            ->get();

        $this->assertCount(2, $savedHeroes);

        $this->assertSame(1, $savedHeroes[0]->sequence);
        $this->assertSame('Hero Kedua (Diedit)', $savedHeroes[0]->title);
        $this->assertSame($superAdmin->id, $savedHeroes[0]->update_by);
        $this->assertSame('Hero Kedua (Diedit)', $savedHeroes[0]->seo->title);
        $this->assertSame('Deskripsi hero kedua diperbarui untuk SEO otomatis.', $savedHeroes[0]->seo->description);
        $this->assertSame($secondMediaPath, $savedHeroes[0]->seo->image);
        $this->assertSame('Alt Kedua Diperbarui', $savedHeroes[0]->getHeroMedia()?->getCustomProperty('alt'));

        $this->assertSame(2, $savedHeroes[1]->sequence);
        $this->assertSame('Hero Ketiga (Baru)', $savedHeroes[1]->title);
        $this->assertSame($superAdmin->id, $savedHeroes[1]->create_by);
        $thirdMedia = $savedHeroes[1]->getHeroMedia();
        $this->assertNotNull($thirdMedia);
        $thirdMediaPath = ltrim($thirdMedia->getPathRelativeToRoot(), '/');
        $this->assertSame('Hero Ketiga (Baru)', $savedHeroes[1]->seo->title);
        $this->assertSame('Petualangan baru di Asia bersama keluarga.', $savedHeroes[1]->seo->description);
        $this->assertSame($thirdMediaPath, $savedHeroes[1]->seo->image);
        $this->assertSame('Panorama Hero Ketiga', $thirdMedia->getCustomProperty('alt'));

        $this->assertDatabaseMissing('home_heroes', ['id' => $firstHero->id]);
        $this->assertDatabaseMissing('seo', ['model_type' => HomeHero::class, 'model_id' => $firstHero->id]);
        Storage::disk('public')->assertMissing($firstMediaPath);
        Storage::disk('public')->assertExists($secondMediaPath);
        Storage::disk('public')->assertExists($thirdMediaPath);
    }

    /**
     * @return array<string, array{0: bool, 1: array<string, mixed>, 2: array<string, string>}>
     */
    public static function invalidHeroProvider(): array
    {
        return [
            'missing title' => [
                true,
                ['title' => ''],
                ['homeHeroes.0.title' => 'required'],
            ],
            'missing image' => [
                false,
                ['image' => [], 'title' => 'Valid Title'],
                ['homeHeroes.0.image' => 'required'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $heroPayload
     * @param  array<string, string>  $expectedErrors
     */
    #[DataProvider('invalidHeroProvider')]
    public function test_edit_setting_validates_hero_items(bool $attachValidImage, array $heroPayload, array $expectedErrors): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $homePage = Page::factory()->home()->create();

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            $component = Livewire::test(EditSetting::class, ['record' => $homePage->id])
                ->callAction(TestAction::make('add')->schemaComponent('homeHeroes'));

            $formData = [];

            foreach ($heroPayload as $field => $value) {
                $formData["homeHeroes.0.{$field}"] = $value;
            }

            if ($attachValidImage) {
                $formData['homeHeroes.0.image'] = UploadedFile::fake()->image('hero.jpg', 1200, 600);
            }

            $component
                ->fillForm($formData)
                ->call('save')
                ->assertHasFormErrors($expectedErrors)
                ->assertNotNotified();
        } finally {
            $undoRepeaterFake();
        }
    }

    public function test_edit_setting_allows_multiple_null_portal_slots_and_rejects_duplicate_categories(): void
    {
        $this->seed(TourCategorySeeder::class);
        $singapore = TourCategory::query()->where('slug', 'singapore')->firstOrFail();

        $superAdmin = User::factory()->superAdmin()->create();
        $homePage = Page::factory()->home()->create();

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            Livewire::test(EditSetting::class, ['record' => $homePage->id])
                ->fillForm([
                    'portal_items' => [
                        ['slot' => 1, 'tour_category_id' => $singapore->id],
                        ['slot' => 2, 'tour_category_id' => null],
                        ['slot' => 3, 'tour_category_id' => null],
                    ],
                ])
                ->call('save')
                ->assertHasNoFormErrors()
                ->assertNotified();

            $homePage = Page::query()->where('page', PageKey::Home)->firstOrFail();
            $this->assertSame([$singapore->id, null, null], $homePage->content['portal_categories']);

            Livewire::test(EditSetting::class, ['record' => $homePage->id])
                ->fillForm([
                    'portal_items' => [
                        ['slot' => 1, 'tour_category_id' => $singapore->id],
                        ['slot' => 2, 'tour_category_id' => $singapore->id],
                        ['slot' => 3, 'tour_category_id' => null],
                    ],
                ])
                ->call('save')
                ->assertHasFormErrors([
                    'portal_items.0.tour_category_id',
                    'portal_items.1.tour_category_id',
                ])
                ->assertNotNotified();
        } finally {
            $undoRepeaterFake();
        }
    }

    /**
     * @return array<string, array{0: list<?string>, 1: int, 2: int, 3: list<string>}>
     */
    public static function portalGridSlotProvider(): array
    {
        return [
            'three categories' => [
                ['vietnam', 'singapore', 'thailand'],
                3,
                0,
                ['Vietnam', 'Singapore', 'Thailand'],
            ],
            'two categories and one cta' => [
                ['singapore', null, 'thailand'],
                2,
                1,
                ['Singapore', 'Thailand', 'Semua Paket Tour'],
            ],
            'one category and two ctas' => [
                [null, 'singapore', null],
                1,
                2,
                ['Singapore', 'Semua Paket Tour', 'Konsultasi WhatsApp'],
            ],
            'zero categories and three ctas' => [
                [null, null, null],
                0,
                3,
                ['Semua Paket Tour', 'Konsultasi WhatsApp', 'Gallery Perjalanan'],
            ],
        ];
    }

    /**
     * @param  list<?string>  $selectedSlugs
     * @param  list<string>  $expectedTitlesInOrder
     */
    #[DataProvider('portalGridSlotProvider')]
    public function test_home_portal_grid_always_renders_three_items_with_static_cta_fallbacks(
        array $selectedSlugs,
        int $expectedCategoryCount,
        int $expectedCtaCount,
        array $expectedTitlesInOrder,
    ): void {
        $this->seed(TourCategorySeeder::class);
        $categoriesBySlug = TourCategory::query()->pluck('id', 'slug');

        $portalCategoryIds = array_map(
            static fn (?string $slug): ?int => $slug !== null ? (int) $categoriesBySlug->get($slug) : null,
            $selectedSlugs,
        );

        Page::factory()->create([
            'page' => PageKey::Home,
            'content' => [
                'heroes' => [],
                'portal_categories' => $portalCategoryIds,
            ],
        ]);

        $mainDomain = (string) config('app.domain');
        $response = $this->get("http://{$mainDomain}/");
        $html = $response->getContent();

        $response->assertOk();
        $this->assertIsString($html);
        $this->assertSame($expectedCategoryCount, substr_count($html, 'data-portal-type="category"'));
        $this->assertSame($expectedCtaCount, substr_count($html, 'data-portal-type="cta"'));
        $this->assertSame(3, substr_count($html, 'data-portal-type="'));
        $response->assertSeeInOrder($expectedTitlesInOrder);
    }

    public function test_home_renders_custom_category_without_mapped_image_using_icon_placeholder(): void
    {
        $japan = TourCategory::factory()->create(['name' => 'Japan', 'slug' => 'japan']);

        Page::factory()->create([
            'page' => PageKey::Home,
            'content' => [
                'heroes' => [],
                'portal_categories' => [$japan->id, null, null],
            ],
        ]);

        $mainDomain = (string) config('app.domain');
        $response = $this->get("http://{$mainDomain}/");

        $response->assertOk();
        $response->assertSee('Japan');
        $response->assertSee('Jelajahi paket tour Japan');
        $response->assertSee('portal-card-media', false);
    }

    public function test_home_renders_heroes_in_saved_order_hides_controls_for_single_slide_omits_buttons_and_renders_seo(): void
    {
        $mainDomain = (string) config('app.domain');

        $homePage = Page::factory()->create([
            'page' => PageKey::Home,
            'content' => [
                'portal_categories' => [null, null, null],
            ],
        ]);

        $firstHero = HomeHero::factory()->create([
            'page_id' => $homePage->id,
            'sequence' => 1,
            'title' => 'Slide Urutan Pertama',
            'caption' => 'Deskripsi SEO utama untuk halaman Home Renas Tour.',
            'image_alt' => 'Alt Gambar Hero Pertama',
            'primary_button_label' => 'Tombol Lama',
            'primary_button_url' => '/tours',
            'secondary_button_label' => 'Tombol Sekunder Lama',
            'secondary_button_url' => '/gallery',
        ]);
        $firstHeroMedia = $firstHero
            ->addMedia(public_path('assets/images/thailand-hero.jpg'))
            ->preservingOriginal()
            ->toMediaCollection(HomeHero::MEDIA_COLLECTION, 'public');

        $singleResponse = $this->get("http://{$mainDomain}/");
        $singleResponse->assertOk();
        $singleResponse->assertSee('<h1 class="v5-hero-title">Slide Urutan Pertama</h1>', false);
        $singleResponse->assertSee($firstHeroMedia->getUrl(), false);
        $singleResponse->assertSee('<title>Slide Urutan Pertama — Renas Tour</title>', false);
        $singleResponse->assertSee('Deskripsi SEO utama untuk halaman Home Renas Tour.');
        $singleResponse->assertSee('<meta property="og:image:alt" content="Alt Gambar Hero Pertama" />', false);
        $singleResponse->assertSee('"@type":"WebPage"', false);
        $singleResponse->assertDontSee('v5-hero-controls', false);
        $singleResponse->assertDontSee('Tombol Lama');
        $singleResponse->assertDontSee('Tombol Sekunder Lama');

        $secondHero = HomeHero::factory()->create([
            'page_id' => $homePage->id,
            'sequence' => 2,
            'title' => 'Slide Urutan Kedua',
            'caption' => 'Deskripsi kedua.',
            'image_alt' => 'Alt Gambar Hero Kedua',
        ]);
        $secondHero
            ->addMedia(public_path('assets/images/singapore-hero.jpg'))
            ->preservingOriginal()
            ->toMediaCollection(HomeHero::MEDIA_COLLECTION, 'public');

        $multiResponse = $this->get("http://{$mainDomain}/");
        $multiResponse->assertOk();
        $multiResponse->assertSee('v5-hero-controls', false);
        $multiResponse->assertSeeInOrder([
            '<h1 class="v5-hero-title">Slide Urutan Pertama</h1>',
            '<h2 class="v5-hero-title">Slide Urutan Kedua</h2>',
        ], false);
    }

    public function test_standalone_home_section_seeders_are_idempotent_and_preserve_unseeded_defaults(): void
    {
        $this->seed(HomeEduBandSeeder::class);

        $homePage = Page::query()->where('page', PageKey::Home)->firstOrFail();
        $this->assertCount(3, $homePage->content['edu_band']['items']);
        $this->assertSame(0, HomeHero::query()->count());
        $this->assertArrayNotHasKey('testimonies', $homePage->content);

        $mainDomain = (string) config('app.domain');
        $this->get("http://{$mainDomain}/")
            ->assertOk()
            ->assertSee('Paspor &amp; Bebas Visa ASEAN', false)
            ->assertSee('Dina Rahmawati');

        $content = $homePage->content;
        $content['edu_band']['title'] = 'Judul Custom';
        $homePage->update(['content' => $content]);

        $this->seed(HomeEduBandSeeder::class);
        $this->assertSame('Judul Custom', $homePage->refresh()->content['edu_band']['title']);

        $this->seed(HomeHeroSeeder::class);
        $this->seed(HomeTestimonySeeder::class);
        $this->seed(HomeHeroSeeder::class);
        $this->seed(HomeTestimonySeeder::class);

        $homePage->refresh();
        $this->assertSame(3, $homePage->homeHeroes()->count());
        $this->assertSame(3, DB::table('seo')->where('model_type', HomeHero::class)->count());
        $this->assertCount(3, $homePage->content['testimonies']['items']);

        $this->get("http://{$mainDomain}/")
            ->assertOk()
            ->assertSee('Singapore Iconic Discovery Bersama Keluarga');
    }

    public function test_super_admin_can_manage_and_reorder_edu_band_and_testimonies_in_edit_setting(): void
    {
        $this->seed(HomeEduBandSeeder::class);
        $this->seed(HomeTestimonySeeder::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $homePage = Page::query()->where('page', PageKey::Home)->firstOrFail();

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            $component = Livewire::test(EditSetting::class, ['record' => $homePage->id])
                ->assertOk();

            $flatComponents = $component->instance()->getSchema('form')->getFlatComponents(withHidden: true);
            $eduRepeater = $flatComponents['edu_band.items'] ?? null;
            $testiRepeater = $flatComponents['testimonies.items'] ?? null;

            $this->assertInstanceOf(Repeater::class, $eduRepeater);
            $this->assertTrue($eduRepeater->isAddable());
            $this->assertTrue($eduRepeater->isDeletable());
            $this->assertTrue($eduRepeater->isReorderableWithDragAndDrop());

            $this->assertInstanceOf(Repeater::class, $testiRepeater);
            $this->assertTrue($testiRepeater->isAddable());
            $this->assertTrue($testiRepeater->isDeletable());
            $this->assertTrue($testiRepeater->isReorderableWithDragAndDrop());

            $component
                ->callAction(TestAction::make('reorder')->schemaComponent('edu_band.items'), arguments: ['items' => ['2', '0', '1']])
                ->callAction(TestAction::make('delete')->schemaComponent('edu_band.items'), arguments: ['item' => '1'])
                ->callAction(TestAction::make('delete')->schemaComponent('testimonies.items'), arguments: ['item' => '0'])
                ->callAction(TestAction::make('delete')->schemaComponent('testimonies.items'), arguments: ['item' => '1'])
                ->callAction(TestAction::make('add')->schemaComponent('testimonies.items'));

            /** @var array<string, mixed> $testiState */
            $testiState = $component->get('data.testimonies.items');
            $testiKeys = array_keys($testiState);
            $addedTestiKey = $testiKeys[1];

            $component
                ->set('data.edu_band.title', 'Tips Penting')
                ->set('data.edu_band.title_highlight', 'Liburan')
                ->set('data.edu_band.subtitle', 'Ringkas sebelum berangkat.')
                ->set('data.edu_band.items.2.icon', EduIcon::Shield->value)
                ->set('data.testimonies.title', 'Kata')
                ->set('data.testimonies.title_highlight', 'Pelanggan')
                ->set('data.testimonies.subtitle', 'Ulasan asli.')
                ->set("data.testimonies.items.{$addedTestiKey}.name", 'Siti Aisyah')
                ->set("data.testimonies.items.{$addedTestiKey}.initials", '')
                ->set("data.testimonies.items.{$addedTestiKey}.tour_label", 'Phuket Escape 4H3M')
                ->set("data.testimonies.items.{$addedTestiKey}.avatar_tone", AvatarTone::Gold->value)
                ->set("data.testimonies.items.{$addedTestiKey}.quote", 'Pelayanan <b>sangat</b> ramah dan rapi.')
                ->call('save')
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $homePage = Page::query()->where('page', PageKey::Home)->firstOrFail();
        $savedEduItems = $homePage->content['edu_band']['items'];
        $savedTestiItems = $homePage->content['testimonies']['items'];

        $this->assertCount(2, $savedEduItems);
        $this->assertSame('Cek Maskapai & Rute Harian', $savedEduItems[0]['title']);
        $this->assertSame(EduIcon::Shield->value, $savedEduItems[0]['icon']);
        $this->assertSame('Paspor & Bebas Visa ASEAN', $savedEduItems[1]['title']);

        $this->assertCount(2, $savedTestiItems);
        $this->assertSame('Nadia Salsabila', $savedTestiItems[0]['name']);
        $this->assertSame('Siti Aisyah', $savedTestiItems[1]['name']);
        $this->assertSame('SA', $savedTestiItems[1]['initials']);
        $this->assertSame(AvatarTone::Gold->value, $savedTestiItems[1]['avatar_tone']);

        $mainDomain = (string) config('app.domain');
        $response = $this->get("http://{$mainDomain}/");

        $response->assertOk();
        $response->assertSee('Tips Penting');
        $response->assertSeeInOrder(['Cek Maskapai &amp; Rute Harian', 'Paspor &amp; Bebas Visa ASEAN'], false);
        $response->assertSee('testi-avatar--twilight', false);
        $response->assertSee('testi-avatar--gold', false);
        $response->assertSee('SA');
        $response->assertSee('Pelayanan &lt;b&gt;sangat&lt;/b&gt; ramah dan rapi.', false);
    }

    public function test_edit_setting_validates_edu_band_and_testimonies_and_home_hides_empty_sections(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $homePage = Page::factory()->home()->create();

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            Livewire::test(EditSetting::class, ['record' => $homePage->id])
                ->callAction(TestAction::make('add')->schemaComponent('edu_band.items'))
                ->callAction(TestAction::make('add')->schemaComponent('testimonies.items'))
                ->fillForm([
                    'edu_band.title' => '',
                    'edu_band.items.0.icon' => 'invalid-icon',
                    'edu_band.items.0.title' => '',
                    'testimonies.title' => '',
                    'testimonies.items.0.name' => '',
                    'testimonies.items.0.avatar_tone' => 'neon-pink',
                ])
                ->call('save')
                ->assertHasFormErrors([
                    'edu_band.title' => 'required',
                    'edu_band.items.0.icon' => 'in',
                    'edu_band.items.0.title' => 'required',
                    'edu_band.items.0.description' => 'required',
                    'testimonies.title' => 'required',
                    'testimonies.items.0.name' => 'required',
                    'testimonies.items.0.avatar_tone' => 'in',
                    'testimonies.items.0.quote' => 'required',
                ])
                ->assertNotNotified();
        } finally {
            $undoRepeaterFake();
        }

        $homePage->update([
            'content' => [
                'edu_band' => ['title' => 'Kosong', 'items' => []],
                'testimonies' => ['title' => 'Kosong', 'items' => []],
            ],
        ]);

        $mainDomain = (string) config('app.domain');
        $this->get("http://{$mainDomain}/")
            ->assertOk()
            ->assertDontSee('<section class="edu-band">', false)
            ->assertDontSee('<section class="testi-band">', false);
    }
}
