<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Itinerary;
use App\Models\Tour;
use Illuminate\Database\Seeder;

class ItinerarySeeder extends Seeder
{
    /**
     * Static daily itinerary items sourced directly from resources/views/visitor/tour-detail.blade.php.
     *
     * @var list<array{
     *     tour_code: string,
     *     day: int,
     *     title: string,
     *     description: string
     * }>
     */
    public const array DEFAULT_ITINERARIES = [
        [
            'tour_code' => 'RNS-SG-001',
            'day' => 1,
            'title' => 'Jakarta – Singapore Changi Airport – Jewel Changi – Check-in Hotel',
            'description' => 'Peserta berkumpul di Bandara Soekarno-Hatta untuk penerbangan menuju Singapura menggunakan Singapore Airlines. Setibanya di Changi Airport, Anda akan mengunjungi air terjun indoor Rain Vortex di Jewel Changi dan bersantap siang, lalu menuju hotel di pusat kota untuk check-in dan beristirahat.',
        ],
        [
            'tour_code' => 'RNS-SG-001',
            'day' => 2,
            'title' => 'Merlion Park – Gardens by the Bay – Marina Bay Sands',
            'description' => 'Setelah sarapan, rombongan menuju Merlion Park untuk berfoto dengan latar Marina Bay. Dilanjutkan menjelajahi Flower Dome dan Cloud Forest di Gardens by the Bay, santap siang menu lokal pilihan, serta menikmati panorama malam dan pertunjukan cahaya Spectra di kawasan Marina Bay Sands.',
        ],
        [
            'tour_code' => 'RNS-SG-001',
            'day' => 3,
            'title' => 'Sentosa Island – Universal Studios Singapore – Orchard Road',
            'description' => 'Hari penuh keseruan di Sentosa Island! Peserta menikmati beragam wahana di Universal Studios Singapore dan berjalan santai di pantai Siloso. Sore harinya kembali ke pusat kota untuk waktu bebas berbelanja di sepanjang Orchard Road.',
        ],
        [
            'tour_code' => 'RNS-SG-001',
            'day' => 4,
            'title' => 'Haji Lane – Bugis Street – Changi Airport – Jakarta',
            'description' => 'Setelah sarapan dan check-out hotel, rombongan mengunjungi kawasan artistik Haji Lane serta berbelanja oleh-oleh khas Singapura di Bugis Street. Siang hari diantar menuju Changi Airport untuk penerbangan kembali ke Jakarta.',
        ],
    ];

    /**
     * Seed the default daily itineraries idempotently without overwriting existing edits.
     */
    public function run(): void
    {
        $requiredTourCodes = array_values(array_unique(array_column(self::DEFAULT_ITINERARIES, 'tour_code')));
        $toursByCode = Tour::query()
            ->whereIn('code', $requiredTourCodes)
            ->pluck('id', 'code');

        if ($toursByCode->count() < count($requiredTourCodes)) {
            $this->call(TourSeeder::class);

            $toursByCode = Tour::query()
                ->whereIn('code', $requiredTourCodes)
                ->pluck('id', 'code');
        }

        foreach (self::DEFAULT_ITINERARIES as $itineraryData) {
            $tourId = $toursByCode->get($itineraryData['tour_code']);

            if ($tourId === null) {
                continue;
            }

            Itinerary::query()->firstOrCreate(
                [
                    'tour_id' => (int) $tourId,
                    'tour_variant_id' => null,
                    'day' => $itineraryData['day'],
                ],
                [
                    'title' => $itineraryData['title'],
                    'description' => $itineraryData['description'],
                ],
            );
        }
    }
}
