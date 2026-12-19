<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tour;
use App\Models\TourPhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class TourPhotoService
{
    public function __construct(
        private readonly SeoService $seoService,
    ) {}

    /**
     * Synchronize Spatie MediaLibrary alt metadata for every TourPhoto and refresh automatic Tour SEO.
     */
    public function syncPhotosMetadataAndSeo(Tour $tour): void
    {
        $tour->photos()
            ->with('media')
            ->get()
            ->each(static function (TourPhoto $tourPhoto) use ($tour): void {
                $photoMedia = $tourPhoto->getPhotoMedia();
                $altText = $tourPhoto->getImageAlt($tour->name);

                if (
                    $photoMedia !== null
                    && ($photoMedia->name !== $altText || $photoMedia->getCustomProperty('alt') !== $altText)
                ) {
                    $photoMedia->name = $altText;
                    $photoMedia->setCustomProperty('alt', $altText);
                    $photoMedia->saveQuietly();
                }
            });

        $tour->unsetRelation('photos');
        $tour->unsetRelation('primaryPhoto');
        $tour->load(['category', 'photos.media']);

        $this->seoService->syncAutomaticForTour($tour);
    }

    /**
     * Seed a Tour's static photos into TourPhoto + Spatie MediaLibrary without removing source files.
     *
     * @param  list<array{asset_path: string, alt: string}>  $photoItems
     */
    public function seedPhotosForTour(Tour $tour, array $photoItems): void
    {
        if ($tour->photos()->exists()) {
            return;
        }

        DB::transaction(function () use ($tour, $photoItems): void {
            $sequence = 1;

            foreach ($photoItems as $photoItem) {
                $sourcePath = public_path($photoItem['asset_path']);

                if (! File::exists($sourcePath)) {
                    continue;
                }

                $altText = $this->normalizeAltText($photoItem['alt'], $tour->name);

                $tourPhoto = TourPhoto::query()->create([
                    'tour_id' => $tour->id,
                    'sequence' => $sequence,
                    'alt' => $altText,
                ]);

                $tourPhoto
                    ->addMedia($sourcePath)
                    ->preservingOriginal()
                    ->usingName($altText)
                    ->usingFileName(basename($photoItem['asset_path']))
                    ->withCustomProperties(['alt' => $altText])
                    ->toMediaCollection(TourPhoto::MEDIA_COLLECTION, 'public');

                $sequence++;
            }
        });

        $this->syncPhotosMetadataAndSeo($tour);
    }

    /**
     * Build ordered image items (url + alt + storage_path) from a Tour's TourPhoto Spatie MediaLibrary records.
     *
     * @return list<array{url: string, alt: string, storage_path: string}>
     */
    public function getTourPhotosPayload(Tour $tour): array
    {
        $photos = $tour->relationLoaded('photos')
            ? $tour->photos
            : $tour->photos()->with('media')->get();

        $payload = [];

        foreach ($photos as $tourPhoto) {
            $media = $tourPhoto->getPhotoMedia();

            if ($media === null) {
                continue;
            }

            $payload[] = [
                'url' => $media->getUrl(),
                'alt' => $tourPhoto->getImageAlt($tour->name),
                'storage_path' => ltrim($media->getPathRelativeToRoot(), '/'),
            ];
        }

        return $payload;
    }

    private function normalizeAltText(mixed $rawAlt, string $fallback): string
    {
        if (is_string($rawAlt) && trim($rawAlt) !== '') {
            return trim($rawAlt);
        }

        return $fallback;
    }
}
