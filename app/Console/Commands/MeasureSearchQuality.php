<?php

namespace App\Console\Commands;

use App\Services\MedicineSearch;
use Illuminate\Console\Command;

class MeasureSearchQuality extends Command
{
    protected $signature = 'pharmaconnect:search-quality';

    protected $description = 'KPI: how many of the test misspellings find the right medicine';

    public function handle(MedicineSearch $search): int
    {
        $terms = require base_path('tests/Fixtures/misspellings.php');
        $first = $top5 = 0;
        $missed = [];

        foreach ($terms as $term => $expected) {
            $names = array_map(static fn ($m) => $m->name_en, array_slice($search->find((string) $term), 0, 5));
            $rank = array_search($expected, $names, true);
            $first += $rank === 0 ? 1 : 0;
            $top5 += $rank !== false ? 1 : 0;
            if ($rank !== 0) {
                $missed[] = [$term, $expected, $names[0] ?? '-'];
            }
        }
        $this->info(sprintf('%d terms: %d right in first place, %d in the first five.', count($terms), $first, $top5));
        $this->table(['Typed', 'Expected', 'First result'], $missed);

        return $top5 >= 0.9 * count($terms) ? self::SUCCESS : self::FAILURE;
    }
}
