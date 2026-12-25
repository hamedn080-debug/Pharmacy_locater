<?php

namespace App\Console\Commands;

use App\Exceptions\RuleViolation;
use App\Models\City;
use App\Models\Role;
use App\Models\User;
use App\Services\Availability;
use App\Services\ReservationService;
use Illuminate\Console\Command;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

/**
 * Many real processes, each with its own database connection, ask for the last
 * units at the same moment. Exactly one may win.
 */
class RaceTest extends Command
{
    protected $signature = 'pharmaconnect:race-test {--processes=50} {--offer=} {--customer=} {--quantity=} {--at=}';

    protected $description = 'Prove that the last box cannot be reserved twice (demo database only)';

    public function handle(Availability $availability, ReservationService $reservations): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('This command writes test rows. It only runs on a local database.');

            return self::FAILURE;
        }
        if ($this->option('customer')) {
            return $this->worker($reservations);
        }

        $n = max(2, min(50, (int) $this->option('processes')));
        $max = (int) config('pharmaconnect.max_units_per_hold');
        $offer = collect($availability->where(Availability::VISIBLE." AND m.dispensing_type <> 'controlled'"))
            ->first(fn ($o) => $o->available >= 1 && $o->available <= $max);
        if ($offer === null) {
            $this->error('No item with 1 to '.$max.' units left. Run: php artisan migrate:fresh --seed');

            return self::FAILURE;
        }

        // Everybody asks for everything that is left, so a second winner would be an oversell.
        $at = microtime(true) + 4 + $n * 0.4;        // time for all processes to start and wait
        $this->line("{$n} processes, {$offer->name_en}, {$offer->available} units left. Starting together...");
        $customers = $this->customers($n);
        $results = Process::pool(function (Pool $pool) use ($customers, $offer, $at): void {
            foreach ($customers as $id) {
                $pool->path(base_path())->timeout(120)->command([
                    PHP_BINARY, 'artisan', 'pharmaconnect:race-test', '--customer='.$id,
                    '--offer='.$offer->offer_id, '--quantity='.$offer->available, '--at='.$at,
                ]);
            }
        })->start()->wait();

        $counts = $results->collect()->map(fn ($r) => trim($r->output()) ?: 'crashed')->countBy(fn ($o) => explode(' ', $o)[0]);
        foreach ($counts as $answer => $count) {
            $this->line("  {$answer}: {$count}");
        }
        foreach (DB::select("SELECT id, customer_id FROM reservations WHERE status = 'active' AND customer_id IN (".implode(',', $customers).')') as $r) {
            $reservations->cancel($r->id, $r->customer_id, 'race test');
        }

        if (($counts['reserved'] ?? 0) === 1 && ($counts['not_enough_stock'] ?? 0) === $n - 1) {
            $this->info('PASSED: one winner, everybody else was refused.');

            return self::SUCCESS;
        }
        $this->error('FAILED');

        return self::FAILURE;
    }

    private function worker(ReservationService $reservations): int
    {
        usleep((int) max(0, ((float) $this->option('at') - microtime(true)) * 1_000_000));
        try {
            $reservations->create((int) $this->option('customer'), (int) $this->option('offer'), (int) $this->option('quantity'));
            $this->line('reserved');
        } catch (RuleViolation $e) {
            $this->line($e->rule);
        }

        return self::SUCCESS;
    }

    /** @return array<int, int> */
    private function customers(int $n): array
    {
        $role = Role::where('name', 'customer')->value('id');
        $city = City::value('id');

        return array_map(function (int $i) use ($role, $city): int {
            $user = User::firstOrNew(['email' => "race{$i}@example.com"]);
            $user->forceFill(['name' => "Race {$i}", 'password' => bin2hex(random_bytes(12)), 'role_id' => $role, 'city_id' => $city])->save();

            return $user->id;
        }, range(1, $n));
    }
}
