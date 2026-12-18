<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class TourVariantSeeder extends Seeder
{
    /**
     * Departure variants sourced directly from resources/views/visitor/tour-detail.blade.php.
     *
     * @var list<array{
     *     tour_code: string,
     *     code: string,
     *     date_from: string,
     *     date_to: string,
     *     day: int,
     *     night: int,
     *     price_adult: float,
     *     price_child: float,
     *     quota: ?int
     * }>
     */
    public const array DEFAULT_VARIANTS = [
        [
            'tour_code' => 'RNS-SG-001',
            'code' => 'RNS-SG-001-20261218',
            'date_from' => '2026-12-18',
            'date_to' => '2026-12-21',
            'day' => 4,
            'night' => 3,
            'price_adult' => 8900000.00,
            'price_child' => 7200000.00,
            'quota' => 6,
        ],
        [
            'tour_code' => 'RNS-SG-001',
            'code' => 'RNS-SG-001-20270115',
            'date_from' => '2027-01-15',
            'date_to' => '2027-01-18',
            'day' => 4,
            'night' => 3,
            'price_adult' => 8900000.00,
            'price_child' => 7200000.00,
            'quota' => 10,
        ],
        [
            'tour_code' => 'RNS-SG-001',
            'code' => 'RNS-SG-001-20270212',
            'date_from' => '2027-02-12',
            'date_to' => '2027-02-15',
            'day' => 4,
            'night' => 3,
            'price_adult' => 8900000.00,
            'price_child' => 7200000.00,
            'quota' => 8,
        ],
        [
            'tour_code' => 'RNS-SG-001',
            'code' => 'RNS-SG-001-20270319',
            'date_from' => '2027-03-19',
            'date_to' => '2027-03-22',
            'day' => 4,
            'night' => 3,
            'price_adult' => 8900000.00,
            'price_child' => 7200000.00,
            'quota' => null,
        ],
    ];

    /**
     * Seed the default tour variants idempotently without overwriting existing edits.
     */
    public function run(): void
    {
        $requiredTourCodes = array_values(array_unique(array_column(self::DEFAULT_VARIANTS, 'tour_code')));
        $toursByCode = Tour::query()
            ->whereIn('code', $requiredTourCodes)
            ->pluck('id', 'code');

        if ($toursByCode->count() < count($requiredTourCodes)) {
            $this->call(TourSeeder::class);

            $toursByCode = Tour::query()
                ->whereIn('code', $requiredTourCodes)
                ->pluck('id', 'code');
        }

        foreach (self::DEFAULT_VARIANTS as $variantData) {
            $tourId = $toursByCode->get($variantData['tour_code']);

            if ($tourId === null) {
                continue;
            }

            TourVariant::query()->firstOrCreate(
                ['code' => $variantData['code']],
                [
                    ...Arr::except($variantData, ['tour_code', 'code']),
                    'tour_id' => (int) $tourId,
                ],
            );
        }
    }
}
