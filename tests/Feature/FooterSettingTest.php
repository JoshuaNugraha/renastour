<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PageKey;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Rules\SafeLinkUrl;
use App\Services\FooterSettingService;
use Database\Seeders\FooterPageSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FooterSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_footer_page_seeder_is_idempotent_and_preserves_existing_edits(): void
    {
        $this->seed(FooterPageSeeder::class);

        $footerPage = Page::query()->where('page', PageKey::Footer)->firstOrFail();
        $this->assertSame(1, Page::query()->where('page', PageKey::Footer)->count());
        $this->assertSame(FooterSettingService::DEFAULT_NAVIGATION, $footerPage->content['navigation']);
        $this->assertSame(FooterSettingService::DEFAULT_DESTINATIONS, $footerPage->content['destinations']);
        $this->assertSame(FooterSettingService::DEFAULT_CONTACT, $footerPage->content['contact']);
        $this->assertSame(FooterSettingService::DEFAULT_PAYMENT, $footerPage->content['payment']);
        $this->assertSame(FooterSettingService::DEFAULT_BOTTOM, $footerPage->content['bottom']);
        $this->assertNull($footerPage->create_by);
        $this->assertNull($footerPage->update_by);

        $content = $footerPage->content;
        $content['navigation']['items'] = [];
        $content['contact']['operating_hours'] = null;
        unset($content['payment']);
        $footerPage->update(['content' => $content]);

        $this->seed(FooterPageSeeder::class);
        $footerPage->refresh();

        $this->assertSame(1, Page::query()->where('page', PageKey::Footer)->count());
        $this->assertSame([], $footerPage->content['navigation']['items']);
        $this->assertNull($footerPage->content['contact']['operating_hours']);
        $this->assertSame(FooterSettingService::DEFAULT_PAYMENT, $footerPage->content['payment']);
    }

    public function test_edit_setting_configures_footer_repeaters_as_addable_deletable_and_reorderable(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $footerPage = Page::factory()->footer()->create();

        $this->actingAs($superAdmin);

        $component = Livewire::test(EditSetting::class, ['record' => $footerPage->id])
            ->assertOk();

        $flatComponents = $component->instance()->getSchema('form')->getFlatComponents(withHidden: true);

        foreach (['footer.navigation.items', 'footer.destinations.items', 'footer.payment.methods'] as $componentKey) {
            $repeater = $flatComponents[$componentKey] ?? null;

            $this->assertInstanceOf(Repeater::class, $repeater);
            $this->assertTrue($repeater->isAddable());
            $this->assertTrue($repeater->isDeletable());
            $this->assertTrue($repeater->isReorderable());
            $this->assertTrue($repeater->isReorderableWithDragAndDrop());
        }
    }

    public function test_super_admin_can_manage_and_reorder_footer_settings_and_renders_across_visitor_pages(): void
    {
        $this->seed(FooterPageSeeder::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $footerPage = Page::query()->where('page', PageKey::Footer)->firstOrFail();
        $setting = Setting::factory()->create([
            'email' => 'hello@renastour.id',
            'whatsapp' => '+62 812-0000-1111',
            'phone' => null,
            'maps' => 'https://maps.google.com/?q=Jakarta',
            'address' => 'Jl. Asia Afrika No. 1',
            'about_us' => 'Sahabat perjalanan keluarga Anda.',
        ]);

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            $component = Livewire::test(EditSetting::class, ['record' => $footerPage->id])
                ->assertOk()
                ->callAction(TestAction::make('reorder')->schemaComponent('footer.navigation.items'), arguments: ['items' => ['1', '0', '2', '3']])
                ->callAction(TestAction::make('delete')->schemaComponent('footer.navigation.items'), arguments: ['item' => '2'])
                ->callAction(TestAction::make('delete')->schemaComponent('footer.navigation.items'), arguments: ['item' => '3'])
                ->callAction(TestAction::make('add')->schemaComponent('footer.navigation.items'))
                ->callAction(TestAction::make('delete')->schemaComponent('footer.destinations.items'), arguments: ['item' => '3'])
                ->callAction(TestAction::make('delete')->schemaComponent('footer.destinations.items'), arguments: ['item' => '2'])
                ->callAction(TestAction::make('reorder')->schemaComponent('footer.payment.methods'), arguments: ['items' => ['3', '0', '1', '2', '4', '5']])
                ->callAction(TestAction::make('delete')->schemaComponent('footer.payment.methods'), arguments: ['item' => '4'])
                ->callAction(TestAction::make('delete')->schemaComponent('footer.payment.methods'), arguments: ['item' => '5']);

            /** @var array<string, mixed> $navState */
            $navState = $component->get('data.footer.navigation.items');
            $navKeys = array_keys($navState);
            $addedNavKey = $navKeys[2];

            $component
                ->set('data.footer.navigation.title', 'Menu Utama')
                ->set("data.footer.navigation.items.{$addedNavKey}.label", 'Blog Resmi')
                ->set("data.footer.navigation.items.{$addedNavKey}.url", 'https://blog.renastour.id')
                ->set('data.footer.destinations.title', 'Negara Favorit')
                ->set('data.footer.contact.title', 'Layanan Pelanggan')
                ->set('data.footer.contact.operating_hours', 'Setiap hari, 08.00 – 20.00 WIB')
                ->set('data.footer.payment.label', 'Pembayaran Terverifikasi:')
                ->set('data.footer.bottom.copyright_text', '© 2026 <b>Renas</b> Tour.')
                ->set('data.footer.bottom.tagline', 'Asia Tenggara')
                ->call('save')
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $footerPage = Page::query()->where('page', PageKey::Footer)->firstOrFail();

        $this->assertSame($superAdmin->id, $footerPage->update_by);
        $this->assertSame([
            ['sequence' => 1, 'label' => 'Paket Tour', 'url' => '/tours'],
            ['sequence' => 2, 'label' => 'Home', 'url' => '/'],
            ['sequence' => 3, 'label' => 'Blog Resmi', 'url' => 'https://blog.renastour.id'],
        ], $footerPage->content['navigation']['items']);
        $this->assertSame([
            ['sequence' => 1, 'name' => 'QRIS'],
            ['sequence' => 2, 'name' => 'BCA'],
            ['sequence' => 3, 'name' => 'MANDIRI'],
            ['sequence' => 4, 'name' => 'BNI'],
        ], $footerPage->content['payment']['methods']);

        $mainDomain = (string) config('app.domain');

        foreach (['/', '/tours'] as $path) {
            $response = $this->get("http://{$mainDomain}{$path}");

            $response->assertOk();
            $response->assertSee('Menu Utama');
            $response->assertSeeInOrder(['Paket Tour', 'Home', 'Blog Resmi']);
            $response->assertSee('href="https://blog.renastour.id"', false);
            $response->assertSee('target="_blank" rel="noopener"', false);
            $response->assertSee('Negara Favorit');
            $response->assertSee('Layanan Pelanggan');
            $response->assertSee('Setiap hari, 08.00 – 20.00 WIB');
            $response->assertSee('Pembayaran Terverifikasi:');
            $response->assertSeeInOrder(['<span>QRIS</span>', '<span>BCA</span>', '<span>MANDIRI</span>', '<span>BNI</span>'], false);
            $response->assertDontSee('<span>VISA</span>', false);
            $response->assertSee('© 2026 &lt;b&gt;Renas&lt;/b&gt; Tour.', false);
            $response->assertSee('Asia Tenggara');
        }
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: array<string, string>}>
     */
    public static function invalidFooterUrlProvider(): array
    {
        return [
            'javascript navigation url' => [
                'footer.navigation.items',
                ['footer.navigation.items.0.label' => 'Bahaya', 'footer.navigation.items.0.url' => 'javascript:alert(1)'],
                ['footer.navigation.items.0.url' => SafeLinkUrl::class],
            ],
            'protocol relative destination url' => [
                'footer.destinations.items',
                ['footer.destinations.items.0.label' => 'Phish', 'footer.destinations.items.0.url' => '//evil.example/phish'],
                ['footer.destinations.items.0.url' => SafeLinkUrl::class],
            ],
        ];
    }

    public function test_edit_setting_validates_required_footer_fields(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $footerPage = Page::factory()->footer()->create();

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            Livewire::test(EditSetting::class, ['record' => $footerPage->id])
                ->callAction(TestAction::make('add')->schemaComponent('footer.navigation.items'))
                ->callAction(TestAction::make('add')->schemaComponent('footer.payment.methods'))
                ->fillForm([
                    'footer.navigation.title' => '',
                    'footer.navigation.items.0.label' => '',
                    'footer.navigation.items.0.url' => '',
                    'footer.destinations.title' => '',
                    'footer.contact.title' => '',
                    'footer.payment.methods.0.name' => '',
                    'footer.bottom.copyright_text' => '',
                ])
                ->call('save')
                ->assertHasFormErrors([
                    'footer.navigation.title' => 'required',
                    'footer.navigation.items.0.label' => 'required',
                    'footer.navigation.items.0.url' => 'required',
                    'footer.destinations.title' => 'required',
                    'footer.contact.title' => 'required',
                    'footer.payment.methods.0.name' => 'required',
                    'footer.bottom.copyright_text' => 'required',
                ])
                ->assertNotNotified();
        } finally {
            $undoRepeaterFake();
        }
    }

    /**
     * @param  array<string, mixed>  $formData
     * @param  array<string, string>  $expectedErrors
     */
    #[DataProvider('invalidFooterUrlProvider')]
    public function test_edit_setting_rejects_unsafe_footer_urls(string $repeaterPath, array $formData, array $expectedErrors): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $footerPage = Page::factory()->footer()->create();

        $this->actingAs($superAdmin);

        $undoRepeaterFake = Repeater::fake();

        try {
            Livewire::test(EditSetting::class, ['record' => $footerPage->id])
                ->callAction(TestAction::make('add')->schemaComponent($repeaterPath))
                ->fillForm($formData)
                ->call('save')
                ->assertHasFormErrors($expectedErrors)
                ->assertNotNotified();
        } finally {
            $undoRepeaterFake();
        }
    }

    public function test_visitor_footer_uses_defaults_when_unseeded_sanitizes_urls_and_hides_empty_sections(): void
    {
        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/")
            ->assertOk()
            ->assertSee('<h4>Navigasi</h4>', false)
            ->assertSee('<h4>Destinasi Populer</h4>', false)
            ->assertSee('<h4>Hubungi Kami</h4>', false)
            ->assertSee('Senin – Sabtu, 09.00 – 18.00 WIB')
            ->assertSee('Metode Pembayaran Resmi:')
            ->assertSee('<span>BCA</span>', false)
            ->assertSee('© 2026 PT Renas Tour &amp; Travel. Seluruh hak cipta dilindungi.', false)
            ->assertSee('Singapura • Thailand • Vietnam');

        Page::factory()->create([
            'page' => PageKey::Footer,
            'content' => [
                'navigation' => [
                    'title' => 'Navigasi',
                    'items' => [],
                ],
                'destinations' => [
                    'title' => 'Destinasi Populer',
                    'items' => [
                        ['sequence' => 1, 'label' => 'Tautan Bahaya', 'url' => 'javascript:alert(1)'],
                        ['sequence' => 2, 'label' => 'Japan', 'url' => '/tours?cat=Japan'],
                    ],
                ],
                'contact' => [
                    'title' => 'Hubungi Kami',
                    'operating_hours' => null,
                ],
                'payment' => [
                    'label' => 'Metode Pembayaran Resmi:',
                    'methods' => [],
                ],
                'bottom' => [
                    'copyright_text' => '© 2026 Renas Tour.',
                    'tagline' => null,
                ],
            ],
        ]);

        $this->get("http://{$mainDomain}/tours")
            ->assertOk()
            ->assertDontSee('<h4>Navigasi</h4>', false)
            ->assertDontSee('javascript:alert(1)', false)
            ->assertDontSee('Tautan Bahaya')
            ->assertSee('href="/tours?cat=Japan"', false)
            ->assertDontSee('Senin – Sabtu, 09.00 – 18.00 WIB')
            ->assertDontSee('v5-pay-strip', false)
            ->assertDontSee('Singapura • Thailand • Vietnam')
            ->assertSee('© 2026 Renas Tour.');
    }
}
