<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VisitorPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function visitorPagesProvider(): array
    {
        return [
            'home' => ['/', 'Singapore Iconic Discovery Bersama Keluarga'],
            'tours' => ['/tours', 'Daftar Paket Tour'],
            'tour detail' => ['/tour-detail', 'Singapore Iconic Discovery 4H3M'],
            'participants' => ['/participants', 'Lengkapi Info Peserta'],
            'payment' => ['/payment', 'Konfirmasi &amp; Pembayaran'],
            'gallery' => ['/gallery', 'Gallery Perjalanan'],
            'company profile' => ['/company-profile', 'Tentang Renas Tour'],
        ];
    }

    #[DataProvider('visitorPagesProvider')]
    public function test_visitor_static_pages_render_on_main_domain(string $path, string $expectedHeading): void
    {
        $mainDomain = (string) config('app.domain');

        $response = $this->get("http://{$mainDomain}{$path}");

        $response->assertOk();
        $response->assertSee($expectedHeading, false);
        $response->assertSee('css/style.css', false);
        $response->assertSee(json_encode(route('filament.customer.auth.login')), false);
    }

    public function test_visitor_routes_return_404_on_admin_subdomain(): void
    {
        $adminDomain = (string) config('app.admin_domain');

        $this->get("http://{$adminDomain}/tours")->assertNotFound();
        $this->get("http://{$adminDomain}/gallery")->assertNotFound();
        $this->get("http://{$adminDomain}/company-profile")->assertNotFound();
    }
}
