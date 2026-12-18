<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class TourSeeder extends Seeder
{
    /**
     * Static tour catalog sourced from public/js/data.js and resources/views/visitor/tour-detail.blade.php.
     *
     * @var list<array{
     *     category_slug: string,
     *     code: string,
     *     name: string,
     *     slug: string,
     *     place_from: string,
     *     place_to: string,
     *     description: string,
     *     date_from: string,
     *     date_to: string,
     *     day: int,
     *     night: int,
     *     price_adult: float,
     *     price_child: float,
     *     has_variants: bool
     * }>
     */
    public const array DEFAULT_TOURS = [
        [
            'category_slug' => 'singapore',
            'code' => 'RNS-SG-001',
            'name' => 'Singapore Iconic Discovery 4H3M',
            'slug' => 'singapore-iconic-discovery-4h3m',
            'place_from' => 'Jakarta',
            'place_to' => 'Singapore',
            'description' => 'Perjalanan 4 hari 3 malam bersama Singapore Airlines menjelajahi ikon modern Singapura, taman tropis kelas dunia, serta hiburan keluarga di Sentosa Island. Termasuk tiket pesawat PP, hotel bintang 4 strategis, transportasi wisata AC, dan pendampingan penuh tour leader dari Jakarta.',
            'date_from' => '2026-12-18',
            'date_to' => '2026-12-21',
            'day' => 4,
            'night' => 3,
            'price_adult' => 8900000.00,
            'price_child' => 7200000.00,
            'has_variants' => true,
        ],
        [
            'category_slug' => 'thailand',
            'code' => 'RNS-TH-001',
            'name' => 'Bangkok & Pattaya Golden Heritage 5H4M',
            'slug' => 'bangkok-pattaya-golden-heritage-5h4m',
            'place_from' => 'Jakarta',
            'place_to' => 'Bangkok & Pattaya, Thailand',
            'description' => 'Menyusuri Chao Phraya menuju Wat Arun, belanja malam di Asiatique, serta wisata pantai hangat di Pattaya.',
            'date_from' => '2027-01-14',
            'date_to' => '2027-01-18',
            'day' => 5,
            'night' => 4,
            'price_adult' => 7450000.00,
            'price_child' => 6200000.00,
            'has_variants' => false,
        ],
        [
            'category_slug' => 'vietnam',
            'code' => 'RNS-VN-001',
            'name' => 'Hanoi & Ha Long Bay Cruise 5H4M',
            'slug' => 'hanoi-ha-long-bay-cruise-5h4m',
            'place_from' => 'Jakarta',
            'place_to' => 'Hanoi & Ha Long Bay, Vietnam',
            'description' => 'Bermalam di kapal pesiar kayu menyusuri tebing kapur Ha Long Bay dan menikmati pesona kota tua Hanoi.',
            'date_from' => '2027-02-06',
            'date_to' => '2027-02-10',
            'day' => 5,
            'night' => 4,
            'price_adult' => 9600000.00,
            'price_child' => 8100000.00,
            'has_variants' => false,
        ],
        [
            'category_slug' => 'vietnam',
            'code' => 'RNS-VN-002',
            'name' => 'Da Nang Golden Bridge & Hoi An 4H3M',
            'slug' => 'da-nang-golden-bridge-hoi-an-4h3m',
            'place_from' => 'Jakarta',
            'place_to' => 'Da Nang & Hoi An, Vietnam',
            'description' => 'Berjalan di atas jembatan tangan Ba Na Hills dan menikmati ribuan lampion malam di tepi sungai Hoi An.',
            'date_from' => '2027-03-11',
            'date_to' => '2027-03-14',
            'day' => 4,
            'night' => 3,
            'price_adult' => 8350000.00,
            'price_child' => 7000000.00,
            'has_variants' => false,
        ],
        [
            'category_slug' => 'thailand',
            'code' => 'RNS-TH-002',
            'name' => 'Phuket & Phi Phi Island Escape 4H3M',
            'slug' => 'phuket-phi-phi-island-escape-4h3m',
            'place_from' => 'Jakarta',
            'place_to' => 'Phuket & Phi Phi, Thailand',
            'description' => 'Snorkeling di laguna toska Phi Phi Islands, matahari terbenam Promthep Cape, dan kuliner khas Phuket.',
            'date_from' => '2027-01-22',
            'date_to' => '2027-01-25',
            'day' => 4,
            'night' => 3,
            'price_adult' => 7900000.00,
            'price_child' => 6600000.00,
            'has_variants' => false,
        ],
        [
            'category_slug' => 'singapore',
            'code' => 'RNS-SG-002',
            'name' => 'Singapore Jewel & Sentosa Express 3H2M',
            'slug' => 'singapore-jewel-sentosa-express-3h2m',
            'place_from' => 'Jakarta',
            'place_to' => 'Singapore',
            'description' => 'Liburan akhir pekan yang ringkas namun santai untuk keluarga: Jewel Changi, Universal Studios, dan Orchard Road.',
            'date_from' => '2026-12-26',
            'date_to' => '2026-12-28',
            'day' => 3,
            'night' => 2,
            'price_adult' => 6850000.00,
            'price_child' => 5750000.00,
            'has_variants' => false,
        ],
    ];

    /**
     * Seed the default tours idempotently without overwriting existing edits.
     */
    public function run(): void
    {
        $requiredSlugs = array_values(array_unique(array_column(self::DEFAULT_TOURS, 'category_slug')));
        $categoriesBySlug = TourCategory::query()
            ->whereIn('slug', $requiredSlugs)
            ->pluck('id', 'slug');

        if ($categoriesBySlug->count() < count($requiredSlugs)) {
            $this->call(TourCategorySeeder::class);

            $categoriesBySlug = TourCategory::query()
                ->whereIn('slug', $requiredSlugs)
                ->pluck('id', 'slug');
        }

        foreach (self::DEFAULT_TOURS as $tourData) {
            $categoryId = $categoriesBySlug->get($tourData['category_slug']);

            if ($categoryId === null) {
                continue;
            }

            Tour::query()->firstOrCreate(
                ['code' => $tourData['code']],
                [
                    ...Arr::except($tourData, ['category_slug', 'code']),
                    'category_id' => (int) $categoryId,
                ],
            );
        }
    }
}
