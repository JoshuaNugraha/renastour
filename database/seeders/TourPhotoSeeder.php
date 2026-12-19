<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tour;
use App\Services\TourPhotoService;
use Illuminate\Database\Seeder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class TourPhotoSeeder extends Seeder
{
    /**
     * Static tour photos and SEO alt texts sourced from resources/views/visitor/tour-detail.blade.php and public/js/data.js.
     *
     * @var array<string, list<array{asset_path: string, alt: string}>>
     */
    public const array DEFAULT_PHOTOS_BY_TOUR_CODE = [
        'RNS-SG-001' => [
            [
                'asset_path' => 'assets/images/singapore-hero.jpg',
                'alt' => 'Marina Bay Sands Singapura',
            ],
            [
                'asset_path' => 'assets/images/singapore-jewel.jpg',
                'alt' => 'Jewel Changi Rain Vortex',
            ],
            [
                'asset_path' => 'assets/images/travelers-group.jpg',
                'alt' => 'Peserta Renas Tour',
            ],
            [
                'asset_path' => 'assets/images/thailand-island.jpg',
                'alt' => 'Wisata Asia Tenggara',
            ],
        ],
        'RNS-TH-001' => [
            [
                'asset_path' => 'assets/images/thailand-hero.jpg',
                'alt' => 'Wat Arun dan Sungai Chao Phraya Bangkok Thailand',
            ],
            [
                'asset_path' => 'assets/images/thailand-island.jpg',
                'alt' => 'Pantai tropis dan perairan jernih Pattaya Thailand',
            ],
            [
                'asset_path' => 'assets/images/travelers-group.jpg',
                'alt' => 'Peserta rombongan Renas Tour di Thailand',
            ],
        ],
        'RNS-VN-001' => [
            [
                'asset_path' => 'assets/images/vietnam-hero.jpg',
                'alt' => 'Pelayaran kapal pesiar tebing kapur Ha Long Bay Vietnam',
            ],
            [
                'asset_path' => 'assets/images/vietnam-hoian.jpg',
                'alt' => 'Suasana lampion malam tepi sungai kota tua Vietnam',
            ],
            [
                'asset_path' => 'assets/images/vietnam-danang.jpg',
                'alt' => 'Panorama perbukitan dan jembatan ikonik Vietnam',
            ],
            [
                'asset_path' => 'assets/images/travelers-group.jpg',
                'alt' => 'Peserta rombongan Renas Tour di Vietnam',
            ],
        ],
        'RNS-VN-002' => [
            [
                'asset_path' => 'assets/images/vietnam-danang.jpg',
                'alt' => 'Jembatan tangan Golden Bridge Ba Na Hills Da Nang Vietnam',
            ],
            [
                'asset_path' => 'assets/images/vietnam-hoian.jpg',
                'alt' => 'Ribuan lampion malam di kota tua Hoi An Vietnam',
            ],
            [
                'asset_path' => 'assets/images/vietnam-hero.jpg',
                'alt' => 'Keindahan alam pesisir Vietnam',
            ],
            [
                'asset_path' => 'assets/images/travelers-group.jpg',
                'alt' => 'Peserta rombongan Renas Tour Da Nang dan Hoi An',
            ],
        ],
        'RNS-TH-002' => [
            [
                'asset_path' => 'assets/images/thailand-island.jpg',
                'alt' => 'Laguna toska Phi Phi Islands dan wisata pantai Phuket',
            ],
            [
                'asset_path' => 'assets/images/thailand-hero.jpg',
                'alt' => 'Panorama budaya dan destinasi wisata Thailand',
            ],
            [
                'asset_path' => 'assets/images/travelers-group.jpg',
                'alt' => 'Peserta rombongan Renas Tour Phuket dan Phi Phi',
            ],
        ],
        'RNS-SG-002' => [
            [
                'asset_path' => 'assets/images/singapore-jewel.jpg',
                'alt' => 'Air terjun indoor Rain Vortex Jewel Changi Singapura',
            ],
            [
                'asset_path' => 'assets/images/singapore-hero.jpg',
                'alt' => 'Marina Bay Sands dan ikon wisata kota Singapura',
            ],
            [
                'asset_path' => 'assets/images/travelers-group.jpg',
                'alt' => 'Peserta liburan keluarga Renas Tour Singapura',
            ],
        ],
    ];

    /**
     * Seed static tour photos into TourPhoto + Spatie MediaLibrary idempotently without overwriting existing media.
     */
    public function run(TourPhotoService $tourPhotoService): void
    {
        Media::query()
            ->where('model_type', Tour::class)
            ->where('collection_name', 'photos')
            ->get()
            ->each(static function (Media $legacyMedia): void {
                $legacyMedia->delete();
            });

        $requiredTourCodes = array_keys(self::DEFAULT_PHOTOS_BY_TOUR_CODE);
        $toursByCode = Tour::query()
            ->with(['category', 'photos.media', 'seo'])
            ->whereIn('code', $requiredTourCodes)
            ->get()
            ->keyBy('code');

        if ($toursByCode->count() < count($requiredTourCodes)) {
            $this->call(TourSeeder::class);

            $toursByCode = Tour::query()
                ->with(['category', 'photos.media', 'seo'])
                ->whereIn('code', $requiredTourCodes)
                ->get()
                ->keyBy('code');
        }

        foreach (self::DEFAULT_PHOTOS_BY_TOUR_CODE as $tourCode => $photoItems) {
            /** @var ?Tour $tour */
            $tour = $toursByCode->get($tourCode);

            if ($tour === null) {
                continue;
            }

            if ($tour->photos->isNotEmpty()) {
                continue;
            }

            $tourPhotoService->seedPhotosForTour($tour, $photoItems);
        }
    }
}
