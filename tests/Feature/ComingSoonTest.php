<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ComingSoonTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function visitorPathsProvider(): array
    {
        return [
            'home' => ['/'],
            'tours' => ['/tours'],
            'tour detail' => ['/tour-detail'],
            'payment' => ['/payment'],
            'gallery' => ['/gallery'],
            'company profile' => ['/company-profile'],
            'coming soon' => ['/coming-soon'],
            'unknown path' => ['/halaman-tidak-dikenal'],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function adminPathsProvider(): array
    {
        return [
            'admin root' => ['/'],
            'admin login' => ['/login'],
            'admin nested path' => ['/users'],
        ];
    }

    #[DataProvider('visitorPathsProvider')]
    public function test_all_visitor_routes_render_coming_soon_page(string $path): void
    {
        $mainDomain = (string) config('app.domain');

        $response = $this->get("http://{$mainDomain}{$path}");

        $response->assertOk();
        $response->assertViewIs('coming-soon');
        $response->assertSee('Coming Soon');
        $response->assertSee('Lepas Landas');
    }

    #[DataProvider('adminPathsProvider')]
    public function test_all_admin_routes_render_coming_soon_page(string $path): void
    {
        $adminDomain = (string) config('app.admin_domain');

        $response = $this->get("http://{$adminDomain}{$path}");

        $response->assertOk();
        $response->assertViewIs('coming-soon');
        $response->assertSee('Coming Soon');
    }
}
