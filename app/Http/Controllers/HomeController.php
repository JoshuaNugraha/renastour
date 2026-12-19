<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\HomeSettingService;
use App\Services\SeoService;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use RalphJSmit\Laravel\SEO\Support\SEOData;

class HomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(SettingService $settingService, HomeSettingService $homeSettingService): View
    {
        $siteSetting = $settingService->getCurrent();
        $homePage = $homeSettingService->getHomePage();
        $homeHeroes = $homeSettingService->getHomeHeroes($homePage);
        $homeWhatsappUrl = $settingService->buildWhatsappUrl(
            $siteSetting,
            'Halo Renas Tour, saya ingin konsultasi tour.',
        );
        $heroSlides = $homeSettingService->getVisitorHeroes($homeHeroes, $homePage);
        $primaryHero = $homeHeroes->first();
        $fallbackSeoData = $primaryHero === null
            ? new SEOData(
                title: 'Renas Tour — Gateway to Memorable Asia Journeys',
                description: (string) config('seo.description.fallback'),
                author: SeoService::DEFAULT_AUTHOR,
                image: (string) config('seo.image.fallback'),
                url: route('visitor.home'),
                enableTitleSuffix: false,
                canonical_url: route('visitor.home'),
            )
            : null;
        $seoImageAlt = $primaryHero?->getImageAlt()
            ?? ($heroSlides[0]['image_alt'] ?? 'Renas Tour');

        return view('visitor.home', [
            'siteSetting' => $siteSetting,
            'siteSettingPayload' => $settingService->formatVisitorPayload($siteSetting),
            'homeWhatsappUrl' => $homeWhatsappUrl,
            'heroSlides' => $heroSlides,
            'portalItems' => $homeSettingService->getVisitorPortalItems($homePage, $homeWhatsappUrl),
            'eduBand' => $homeSettingService->getVisitorEduBand($homePage),
            'testimonies' => $homeSettingService->getVisitorTestimonies($homePage),
            'seoModel' => $primaryHero,
            'seoData' => $fallbackSeoData,
            'seoImageAlt' => $seoImageAlt,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): void
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): void
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): void
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id): void
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): void
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): void
    {
        //
    }
}
