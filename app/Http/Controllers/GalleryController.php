<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\VisitorGalleryFilterRequest;
use App\Services\VisitorGalleryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(VisitorGalleryFilterRequest $request, VisitorGalleryService $visitorGalleryService): View
    {
        $gallery = $visitorGalleryService->getGalleryData($request->filterParams());
        $selectedCategory = $gallery['selected_category'];

        return view('visitor.gallery', [
            'gallery' => $gallery,
            'seoModel' => $selectedCategory,
            'seoData' => $selectedCategory === null ? $visitorGalleryService->buildGalleryPageSeoData($gallery) : null,
            'seoImageAlt' => $gallery['seo_image_alt'],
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
