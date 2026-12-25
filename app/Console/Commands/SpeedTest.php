<?php

namespace App\Console\Commands;

use App\Services\MedicineSearch;
use App\Services\PharmacyFinder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SpeedTest extends Command
{
    protected $signature = 'pharmaconnect:speed-test';

    protected $description = 'KPI: time of a complete search (find, alternatives, distance, stock)';

    public function handle(MedicineSearch $search, PharmacyFinder $finder): int
    {
        $times = [];
        foreach (array_keys(require base_path('tests/Fixtures/misspellings.php')) as $term) {
            $start = hrtime(true);
            $found = $search->find((string) $term);
            $ids = array_map(static fn ($m) => (int) $m->id, [...$found, ...$search->alternatives($found)]);
            $finder->offers($ids, $finder->pharmacies(['lat' => 15.55, 'lng' => 32.53]));
            $times[(string) $term] = (hrtime(true) - $start) / 1e6;
        }
        asort($times);
        $values = array_values($times);
        $p95 = $values[(int) ceil(count($values) * 0.95) - 1];

        $this->info(sprintf('%d medicines, %d pharmacies, %d searches', DB::table('medicines')->count(), DB::table('pharmacies')->count(), count($values)));
        $this->info(sprintf('median %.0f ms, 95%% under %.0f ms, slowest %.0f ms (%s)', $values[intdiv(count($values), 2)], $p95, end($values), array_key_last($times)));

        return $p95 < 1000 ? self::SUCCESS : self::FAILURE;
    }
}
