<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\VisitorTourDetailRequest;
use App\Models\Tour;
use App\Services\SettingService;
use App\Services\VisitorTourService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use RalphJSmit\Laravel\SEO\Support\SEOData;

class TourDetailController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(
        VisitorTourDetailRequest $request,
        VisitorTourService $visitorTourService,
        SettingService $settingService,
    ): View {
        $requestedSlug = $request->requestedSlug();
        $pageData = $visitorTourService->getDetailPageData(
            $requestedSlug,
            allowFallback: $requestedSlug === null,
        );

        if ($pageData === null) {
            abort(404);
        }

        return $this->renderDetailView(
            $pageData['detail'],
            $pageData['seo_model'],
            $pageData['seo_data'],
            $settingService,
        );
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
    public function show(
        string $tourSlug,
        VisitorTourService $visitorTourService,
        SettingService $settingService,
    ): View {
        $pageData = $visitorTourService->getDetailPageData($tourSlug, allowFallback: false);

        if ($pageData === null) {
            abort(404);
        }

        return $this->renderDetailView(
            $pageData['detail'],
            $pageData['seo_model'],
            $pageData['seo_data'],
            $settingService,
        );
    }

    /**
     * @param  array<string, mixed>  $tourDetail
     */
    private function renderDetailView(
        array $tourDetail,
        ?Tour $seoModel,
        ?SEOData $seoData,
        SettingService $settingService,
    ): View {
        $siteSetting = $settingService->getCurrent();
        $tourName = (string) ($tourDetail['name'] ?? 'Renas Tour');
        $seoImageAlt = $seoModel?->getPrimaryPhotoAlt()
            ?? (string) ($tourDetail['images'][0]['alt'] ?? $tourName);

        return view('visitor.tour-detail', [
            'tourDetail' => $tourDetail,
            'seoModel' => $seoModel,
            'seoData' => $seoData,
            'seoImageAlt' => $seoImageAlt,
            'siteSettingPayload' => $settingService->formatVisitorPayload($siteSetting),
            'tourWhatsappUrl' => $settingService->buildWhatsappUrl(
                $siteSetting,
                "Halo Renas Tour, saya ingin konsultasi paket {$tourName}.",
            ),
        ]);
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
