<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        // Approximate city centres, used when the patient does not share a location.
        $cities = [
            ['الخرطوم', 'Khartoum', 15.5007, 32.5599],
            ['أم درمان', 'Omdurman', 15.6445, 32.4777],
            ['بحري', 'Khartoum North', 15.6333, 32.5333],
            ['بورتسودان', 'Port Sudan', 19.6158, 37.2164],
            ['ود مدني', 'Wad Madani', 14.4012, 33.5199],
        ];

        foreach ($cities as [$ar, $en, $lat, $lng]) {
            DB::table('cities')->insert([
                'name_ar' => $ar, 'name_en' => $en, 'latitude' => $lat, 'longitude' => $lng,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
