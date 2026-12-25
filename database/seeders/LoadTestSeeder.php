<?php

namespace Database\Seeders;

use App\Support\ArabicNormalizer;
use App\Support\CompositionKey;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Adds invented medicines and pharmacies until there are 1000 and 200, to measure
 * the speed of a search. Run it on the test copy, after the normal seeders:
 *
 *     php artisan db:seed --class=LoadTestSeeder
 *     php artisan pharmaconnect:speed-test
 */
class LoadTestSeeder extends Seeder
{
    private const MEDICINES = 1000;

    private const PHARMACIES = 200;

    private const ITEMS_PER_PHARMACY = 60;

    /** Latin and Arabic syllables that sound the same. */
    private const SYLLABLES = [
        ['ba', 'با'], ['ce', 'سي'], ['di', 'دي'], ['fo', 'فو'], ['ga', 'جا'], ['ke', 'كي'], ['li', 'لي'], ['mo', 'مو'],
        ['na', 'نا'], ['pre', 'بري'], ['ro', 'رو'], ['sta', 'ستا'], ['ti', 'تي'], ['va', 'فا'], ['xi', 'كسي'], ['zo', 'زو'],
    ];

    private const ENDINGS = [['cin', 'سين'], ['lol', 'لول'], ['pril', 'بريل'], ['zole', 'زول'], ['mab', 'ماب'], ['dine', 'دين'], ['tan', 'تان'], ['fen', 'فين']];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Load test data is only for a local database.');
        }
        mt_srand(7);                                   // the same data every time

        $now = now()->toDateTimeString();
        $medicines = $this->medicines($now);
        $owner = DB::table('users')->where('email', 'owner3@example.com')->value('id');
        $cities = DB::table('cities')->get()->all();
        $expiry = now()->addDays(400)->toDateString();

        for ($n = DB::table('pharmacies')->count() + 1; $n <= self::PHARMACIES; $n++) {
            $city = $cities[$n % count($cities)];
            $pharmacy = DB::table('pharmacies')->insertGetId([
                'owner_id' => $owner, 'city_id' => $city->id, 'name_ar' => "صيدلية اختبار الحمل {$n}", 'license_number' => "LOAD-{$n}",
                'phone' => '+249900000000', 'address_ar' => 'عنوان اختبار',
                'latitude' => $city->latitude + mt_rand(-900, 900) / 10000, 'longitude' => $city->longitude + mt_rand(-900, 900) / 10000,
                'review_status' => 'approved', 'is_24h' => true, 'stock_updated_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::transaction(function () use ($pharmacy, $medicines, $expiry, $now): void {
                foreach ((array) array_rand($medicines, self::ITEMS_PER_PHARMACY) as $key) {
                    $item = DB::table('pharmacy_medicine')->insertGetId([
                        'pharmacy_id' => $pharmacy, 'medicine_id' => $medicines[$key], 'price' => mt_rand(10, 200) * 100,
                        'reorder_level' => 5, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    DB::table('stock_batches')->insert([
                        'pharmacy_medicine_id' => $item, 'batch_number' => 'LOAD', 'expiry_date' => $expiry,
                        'quantity' => mt_rand(0, 60), 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            });
        }
    }

    /** @return array<int, int> ids of all active medicines */
    private function medicines(string $now): array
    {
        $names = [];
        $missing = self::MEDICINES - DB::table('medicines')->count();
        while (count($names) < $missing) {
            $latin = $arabic = '';
            foreach ((array) array_rand(self::SYLLABLES, 2) as $key) {
                $latin .= self::SYLLABLES[$key][0];
                $arabic .= self::SYLLABLES[$key][1];
            }
            [$l, $a] = self::ENDINGS[mt_rand(0, count(self::ENDINGS) - 1)];
            $strength = [100, 250, 500][mt_rand(0, 2)];
            $names[ucfirst($latin.$l).' '.$strength] = [$arabic.$a, $strength];
        }

        DB::transaction(function () use ($names, $now): void {
            foreach ($names as $english => [$arabic, $strength]) {
                $ingredient = DB::table('active_ingredients')->insertGetId([
                    'name_ar' => "مادة {$arabic}", 'name_en' => "Load {$english}", 'created_at' => $now, 'updated_at' => $now,
                ]);
                $medicine = DB::table('medicines')->insertGetId([
                    'name_ar' => $arabic, 'name_en' => $english, 'dosage_form' => 'tablet', 'pack_size' => '20 قرص', 'dispensing_type' => 'otc',
                    'search_text' => ArabicNormalizer::normalize("{$arabic} {$english}"),
                    'composition_key' => CompositionKey::make('tablet', [['ingredient_id' => $ingredient, 'value' => $strength, 'unit' => 'mg', 'per_ml' => null]]),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('medicine_ingredient')->insert([
                    'medicine_id' => $medicine, 'active_ingredient_id' => $ingredient, 'strength_value' => $strength, 'strength_unit' => 'mg',
                ]);
            }
        });

        return DB::table('medicines')->where('is_active', true)->pluck('id')->all();
    }
}
