<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

/**
 * Tests run on the demo data in a separate MySQL database (see phpunit.xml).
 * Every test runs inside a transaction, so the next one starts clean.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function user(string $key): User
    {
        return User::where('email', $key.'@example.com')->firstOrFail();
    }

    /** Id of a medicine in a demo pharmacy, for example offer('Panadol 500', 1). */
    protected function offer(string $medicine, int $pharmacy): int
    {
        return DB::table('pharmacy_medicine AS pm')->join('medicines AS m', 'm.id', '=', 'pm.medicine_id')
            ->where('m.name_en', $medicine)->where('pm.pharmacy_id', $pharmacy)->value('pm.id');
    }

    protected function shelf(int $offer): int
    {
        return (int) DB::selectOne('SELECT COALESCE(SUM(quantity), 0) AS q FROM stock_batches WHERE pharmacy_medicine_id = ?', [$offer])->q;
    }
}
