<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PageKey;
use App\Enums\StatTone;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Models\Page;
use App\Models\User;
use App\Rules\SafeLinkUrl;
use App\Services\CompanyProfileSettingService;
use Database\Seeders\CompanyProfilePageSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class CompanyProfileSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        Storage::fake('public');
    }

    public function test_company_profile_page_seeder_is_idempotent_seeds_visitor_content_and_media_and_preserves_existing_edits(): void
    {
        $this->seed(CompanyProfilePageSeeder::class);

        $companyProfilePage = Page::query()->with('media')->where('page', PageKey::CompanyProfile)->firstOrFail();

        $this->assertSame(1, Page::query()->where('page', PageKey::CompanyProfile)->count());
        $this->assertSame(CompanyProfileSettingService::DEFAULT_BANNER, $companyProfilePage->content['banner']);
        $this->assertSame(CompanyProfileSettingService::DEFAULT_STORY, $companyProfilePage->content['story']);
        $this->assertSame(CompanyProfileSettingService::DEFAULT_STATS, $companyProfilePage->content['stats']);
        $this->assertSame(CompanyProfileSettingService::DEFAULT_CARDS, $companyProfilePage->content['cards']);
        $this->assertNull($companyProfilePage->create_by);
        $this->assertNull($companyProfilePage->update_by);
        $this->assertTrue(File::exists(public_path(CompanyProfileSettingService::DEFAULT_STORY_IMAGE_ASSET)));

        $storyMedia = $companyProfilePage->getCompanyProfileStoryMedia();
        $this->assertNotNull($storyMedia);
        $this->assertSame(CompanyProfileSettingService::DEFAULT_STORY['image_alt'], $storyMedia->getCustomProperty('alt'));
        Storage::disk('public')->assertExists(ltrim($storyMedia->getPathRelativeToRoot(), '/'));

        $content = $companyProfilePage->content;
        $content['banner']['title'] = 'Profil Custom';
        $content['stats'] = [];
        unset($content['cards']);
        $companyProfilePage->update(['content' => $content]);
        $companyProfilePage->clearMediaCollection(Page::COMPANY_PROFILE_STORY_IMAGE_COLLECTION);

        $this->seed(CompanyProfilePageSeeder::class);
        $companyProfilePage->refresh();
        $companyProfilePage->unsetRelation('media');

        $this->assertSame(1, Page::query()->where('page', PageKey::CompanyProfile)->count());
        $this->assertSame('Profil Custom', $companyProfilePage->content['banner']['title']);
        $this->assertSame([], $companyProfilePage->content['stats']);
        $this->assertSame(CompanyProfileSettingService::DEFAULT_CARDS, $companyProfilePage->content['cards']);
        $this->assertNull($companyProfilePage->getCompanyProfileStoryMedia());
    }

    public function test_edit_setting_configures_company_profile_form_without_any_subtext_and_with_reorderable_repeaters(): void
    {
        $this->seed(CompanyProfilePageSeeder::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $companyProfilePage = Page::query()->where('page', PageKey::CompanyProfile)->firstOrFail();

        $this->actingAs($superAdmin);

        $component = Livewire::test(EditSetting::class, ['record' => $companyProfilePage->id])
            ->assertOk();

        $formSchema = $component->instance()->getSchema('form');
        $flatComponents = $formSchema->getFlatComponents(withHidden: true);

        foreach (['company_profile.stats', 'company_profile.cards'] as $componentKey) {
            $repeater = $flatComponents[$componentKey] ?? null;

            $this->assertInstanceOf(Repeater::class, $repeater);
            $this->assertTrue($repeater->isAddable());
            $this->assertTrue($repeater->isDeletable());
            $this->assertTrue($repeater->isReorderable());
            $this->assertTrue($repeater->isReorderableWithDragAndDrop());
        }

        $inspectedFieldsCount = 0;
        $inspectedSectionsCount = 0;

        $this->assertNoSubtextInSchema($formSchema, $inspectedFieldsCount, $inspectedSectionsCount);

        $this->assertSame(3, $inspectedSectionsCount);
        $this->assertGreaterThanOrEqual(16, $inspectedFieldsCount);
    }

    public function test_super_admin_can_manage_reorder_upload_story_image_and_render_company_profile_page(): void
    {
        $this->seed(CompanyProfilePageSeeder::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $companyProfilePage = Page::query()->with('media')->where('page', PageKey::CompanyProfile)->firstOrFail();
        $previousMedia = $companyProfilePage->getCompanyProfileStoryMedia();
        $this->assertNotNull($previousMedia);
        $previousMediaPath = ltrim($previousMedia->getPathRelativeToRoot(), '/');

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            $uploadedStoryImage = UploadedFile::fake()->image('team-office.jpg', 1200, 900);

            $component = Livewire::test(EditSetting::class, ['record' => $companyProfilePage->id])
                ->assertOk()
                ->callAction(TestAction::make('reorder')->schemaComponent('company_profile.stats'), arguments: ['items' => ['3', '0', '1', '2']])
                ->callAction(TestAction::make('delete')->schemaComponent('company_profile.stats'), arguments: ['item' => '1'])
                ->callAction(TestAction::make('delete')->schemaComponent('company_profile.stats'), arguments: ['item' => '2'])
                ->callAction(TestAction::make('add')->schemaComponent('company_profile.stats'))
                ->callAction(TestAction::make('reorder')->schemaComponent('company_profile.cards'), arguments: ['items' => ['2', '0', '1']])
                ->callAction(TestAction::make('delete')->schemaComponent('company_profile.cards'), arguments: ['item' => '1'])
                ->callAction(TestAction::make('add')->schemaComponent('company_profile.cards'));

            /** @var array<string, mixed> $statsState */
            $statsState = $component->get('data.company_profile.stats');
            $statsKeys = array_keys($statsState);
            $addedStatKey = $statsKeys[2];

            /** @var array<string, mixed> $cardsState */
            $cardsState = $component->get('data.company_profile.cards');
            $cardsKeys = array_keys($cardsState);
            $addedCardKey = $cardsKeys[2];

            $component
                ->set('data.company_profile.banner.title', 'Profil PT Renas Tour')
                ->set('data.company_profile.banner.subtitle', 'Mitra perjalanan <b>terpercaya</b> sejak 2016.')
                ->set('data.company_profile.story.title', 'Perjalanan yang')
                ->set('data.company_profile.story.title_highlight', 'Aman & Nyaman')
                ->set('data.company_profile.story.body', "Paragraf pertama tentang Renas Tour.\n\nParagraf kedua baris 1.\nParagraf kedua baris 2.")
                ->set('data.company_profile.story.cta_label', 'Hubungi Kami')
                ->set('data.company_profile.story.cta_url', 'https://renastour.id/kontak')
                ->set('data.company_profile.story.image_alt', 'Tim Renas Tour Jakarta')
                ->set('data.story_image', [$uploadedStoryImage])
                ->set("data.company_profile.stats.{$addedStatKey}.value", '50+')
                ->set("data.company_profile.stats.{$addedStatKey}.label", 'Kota destinasi unggulan')
                ->set("data.company_profile.stats.{$addedStatKey}.tone", StatTone::Gold->value)
                ->set("data.company_profile.cards.{$addedCardKey}.title", 'Legalitas Resmi')
                ->set("data.company_profile.cards.{$addedCardKey}.description", "ASITA Jakarta\nNIB Terverifikasi")
                ->call('save')
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $companyProfilePage = Page::query()->with('media')->where('page', PageKey::CompanyProfile)->firstOrFail();

        $this->assertSame($superAdmin->id, $companyProfilePage->update_by);
        $this->assertSame('Profil PT Renas Tour', $companyProfilePage->content['banner']['title']);
        $this->assertSame([
            ['sequence' => 1, 'value' => '24 / 7', 'label' => 'Dukungan operasional selama perjalanan', 'tone' => StatTone::Gold->value],
            ['sequence' => 2, 'value' => '10+', 'label' => 'Tahun pengalaman mendampingi wisatawan', 'tone' => StatTone::Azure->value],
            ['sequence' => 3, 'value' => '50+', 'label' => 'Kota destinasi unggulan', 'tone' => StatTone::Gold->value],
        ], $companyProfilePage->content['stats']);
        $this->assertSame([
            [
                'sequence' => 1,
                'title' => 'Kantor Pusat Jakarta',
                'description' => "PT Renas Tour & Travel\nJl. Jenderal Sudirman Kav. 45, Jakarta Selatan 12930\nWhatsApp: +62 812-8800-9911",
            ],
            [
                'sequence' => 2,
                'title' => 'Visi Kami',
                'description' => 'Menjadi biro perjalanan Asia pilihan utama keluarga dan korporasi Indonesia melalui keandalan jadwal serta keramahan layanan.',
            ],
            [
                'sequence' => 3,
                'title' => 'Legalitas Resmi',
                'description' => "ASITA Jakarta\nNIB Terverifikasi",
            ],
        ], $companyProfilePage->content['cards']);

        $newMedia = $companyProfilePage->getCompanyProfileStoryMedia();
        $this->assertNotNull($newMedia);
        $this->assertSame(1, Media::query()->where('model_type', Page::class)->where('model_id', $companyProfilePage->id)->count());
        $this->assertSame('Tim Renas Tour Jakarta', $newMedia->getCustomProperty('alt'));
        Storage::disk('public')->assertMissing($previousMediaPath);
        Storage::disk('public')->assertExists(ltrim($newMedia->getPathRelativeToRoot(), '/'));

        $mainDomain = (string) config('app.domain');
        $response = $this->get("http://{$mainDomain}/company-profile");

        $response->assertOk();
        $response->assertSee('<h1>Profil PT Renas Tour</h1>', false);
        $response->assertSee('Mitra perjalanan &lt;b&gt;terpercaya&lt;/b&gt; sejak 2016.', false);
        $response->assertSee('Perjalanan yang');
        $response->assertSee('<span>Aman &amp; Nyaman</span>', false);
        $response->assertSee('Paragraf pertama tentang Renas Tour.');
        $response->assertSee('Paragraf kedua baris 1.<br />', false);
        $response->assertSee('Paragraf kedua baris 2.');
        $response->assertSee('href="https://renastour.id/kontak"', false);
        $response->assertSee('target="_blank" rel="noopener"', false);
        $response->assertSee('Hubungi Kami');
        $response->assertSee($newMedia->getUrl(), false);
        $response->assertSee('alt="Tim Renas Tour Jakarta"', false);
        $response->assertSeeInOrder(['24 / 7', '10+', '50+']);
        $response->assertSee('data-stat-tone="gold"', false);
        $response->assertSee('data-stat-tone="azure"', false);
        $response->assertSeeInOrder(['Kantor Pusat Jakarta', 'Visi Kami', 'Legalitas Resmi']);
        $response->assertSee('ASITA Jakarta<br />', false);
        $response->assertSee('NIB Terverifikasi');
        $response->assertSee('"@type":"AboutPage"', false);
    }

    public function test_super_admin_updating_only_story_image_updates_page_audit_fields(): void
    {
        $this->seed(CompanyProfilePageSeeder::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $companyProfilePage = Page::query()->with('media')->where('page', PageKey::CompanyProfile)->firstOrFail();
        $previousMediaUuid = $companyProfilePage->getCompanyProfileStoryMedia()?->uuid;

        $this->actingAs($superAdmin);

        Livewire::test(EditSetting::class, ['record' => $companyProfilePage->id])
            ->assertOk()
            ->set('data.story_image', [UploadedFile::fake()->image('replacement.jpg', 1000, 750)])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $companyProfilePage->refresh();
        $companyProfilePage->unsetRelation('media');

        $newMedia = $companyProfilePage->getCompanyProfileStoryMedia();
        $this->assertNotNull($newMedia);
        $this->assertNotSame($previousMediaUuid, $newMedia->uuid);
        $this->assertSame($superAdmin->id, $companyProfilePage->update_by);
    }

    public function test_edit_setting_validates_required_company_profile_fields_and_invalid_stat_tone(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $companyProfilePage = Page::factory()->companyProfile()->create();

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            Livewire::test(EditSetting::class, ['record' => $companyProfilePage->id])
                ->callAction(TestAction::make('add')->schemaComponent('company_profile.stats'))
                ->callAction(TestAction::make('add')->schemaComponent('company_profile.cards'))
                ->fillForm([
                    'company_profile.banner.title' => '',
                    'company_profile.story.title' => '',
                    'company_profile.story.body' => '',
                    'company_profile.stats.0.value' => '',
                    'company_profile.stats.0.label' => '',
                    'company_profile.stats.0.tone' => 'crimson',
                    'company_profile.cards.0.title' => '',
                    'company_profile.cards.0.description' => '',
                ])
                ->call('save')
                ->assertHasFormErrors([
                    'company_profile.banner.title' => 'required',
                    'company_profile.story.title' => 'required',
                    'company_profile.story.body' => 'required',
                    'company_profile.stats.0.value' => 'required',
                    'company_profile.stats.0.label' => 'required',
                    'company_profile.stats.0.tone' => 'in',
                    'company_profile.cards.0.title' => 'required',
                    'company_profile.cards.0.description' => 'required',
                ])
                ->assertNotNotified();
        } finally {
            $undoRepeaterFake();
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidCompanyProfileUrlProvider(): array
    {
        return [
            'javascript cta url' => ['javascript:alert(1)'],
            'protocol relative cta url' => ['//evil.example/phish'],
        ];
    }

    #[DataProvider('invalidCompanyProfileUrlProvider')]
    public function test_edit_setting_rejects_unsafe_company_profile_cta_urls(string $unsafeUrl): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $companyProfilePage = Page::factory()->companyProfile()->create();

        $this->actingAs($superAdmin);

        Livewire::test(EditSetting::class, ['record' => $companyProfilePage->id])
            ->fillForm([
                'company_profile.story.cta_url' => $unsafeUrl,
            ])
            ->call('save')
            ->assertHasFormErrors([
                'company_profile.story.cta_url' => SafeLinkUrl::class,
            ])
            ->assertNotNotified();
    }

    public function test_visitor_company_profile_uses_defaults_when_unseeded_sanitizes_urls_and_hides_empty_sections(): void
    {
        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/company-profile")
            ->assertOk()
            ->assertSee('<h1>Tentang Renas Tour</h1>', false)
            ->assertSee('Menghadirkan Liburan yang')
            ->assertSee('<span>Terencana &amp; Hangat</span>', false)
            ->assertSee('Lihat Paket Tour Kami')
            ->assertSee('assets/images/travelers-group.jpg', false)
            ->assertSee('10+')
            ->assertSee('14.500+')
            ->assertSee('98%')
            ->assertSee('24 / 7')
            ->assertSee('Visi Kami')
            ->assertSee('Misi Kami')
            ->assertSee('Kantor Pusat Jakarta');

        Page::factory()->companyProfile()->create([
            'content' => [
                'banner' => [
                    'title' => 'Tentang Kami',
                    'subtitle' => null,
                ],
                'story' => [
                    'title' => 'Cerita Singkat',
                    'title_highlight' => null,
                    'body' => 'Satu paragraf singkat saja.',
                    'cta_label' => 'Tautan Bahaya',
                    'cta_url' => 'javascript:alert(1)',
                    'image_alt' => 'Foto Profil',
                ],
                'stats' => [],
                'cards' => [],
            ],
        ]);

        $this->get("http://{$mainDomain}/company-profile")
            ->assertOk()
            ->assertSee('<h1>Tentang Kami</h1>', false)
            ->assertSee('Cerita Singkat')
            ->assertSee('Satu paragraf singkat saja.')
            ->assertDontSee('javascript:alert(1)', false)
            ->assertDontSee('Tautan Bahaya')
            ->assertDontSee('<div class="stats-row">', false)
            ->assertDontSee('<div class="edu-grid"', false);
    }

    private function assertNoSubtextInSchema(Schema $schema, int &$inspectedFieldsCount, int &$inspectedSectionsCount): void
    {
        foreach ($schema->getComponents(withActions: false, withHidden: true) as $component) {
            $this->assertNoSubtextInComponent($component, $inspectedFieldsCount, $inspectedSectionsCount);
        }
    }

    private function assertNoSubtextInComponent(Component $component, int &$inspectedFieldsCount, int &$inspectedSectionsCount): void
    {
        if ($component instanceof Section) {
            $inspectedSectionsCount++;
            $this->assertNull($component->getDescription(), 'Section must not have subtext description.');
        }

        if ($component instanceof Field) {
            $inspectedFieldsCount++;
            $this->assertNull($component->getHelperTextId(), sprintf('Field [%s] must not have helperText.', $component->getStatePath()));
            $this->assertNull($component->getChildSchema(Field::BELOW_CONTENT_SCHEMA_KEY), sprintf('Field [%s] must not have below-content subtext.', $component->getStatePath()));
            $this->assertNull($component->getChildSchema(Field::BELOW_LABEL_SCHEMA_KEY), sprintf('Field [%s] must not have below-label subtext.', $component->getStatePath()));
            $this->assertNull($component->getHint(), sprintf('Field [%s] must not have hint.', $component->getStatePath()));
        }

        foreach ($component->getChildSchemas(withHidden: true) as $childSchema) {
            $this->assertNoSubtextInSchema($childSchema, $inspectedFieldsCount, $inspectedSectionsCount);
        }

        if ($component instanceof Repeater) {
            $this->assertNoSubtextInSchema($component->getChildSchema(), $inspectedFieldsCount, $inspectedSectionsCount);
        }
    }
}
