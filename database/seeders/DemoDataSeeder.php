<?php

namespace Database\Seeders;

use App\Support\ArabicNormalizer;
use App\Support\CompositionKey;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * DEMO DATA. Pharmacies, owners, phones, prices, stock and barcodes are invented.
 * Every pharmacy name contains the word "تجريبية". Medicine names and strengths are
 * real products, used only so that searching feels realistic.
 *
 * The difficult cases the project must handle are marked with CASE below.
 */
class DemoDataSeeder extends Seeder
{
    /** @var array<string, int> */
    private array $users = [];

    /** @var array<string, int> */
    private array $medicines = [];

    /** @var array<int, int> */
    private array $pharmacies = [];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedUsers();
            $this->seedPharmacies();
            $this->seedMedicines();
            $this->seedInventory();
            $this->seedReservations();
            $this->seedCrm();
            $this->seedSuppliers();
        });
    }

    private function seedUsers(): void
    {
        $roles = DB::table('roles')->pluck('id', 'name');
        $city = DB::table('cities')->where('name_en', 'Khartoum')->value('id');
        $password = Hash::make('password');

        $people = [
            ['admin', 'admin', 'مدير تجريبي'],
            ['owner1', 'pharmacy_owner', 'مالك تجريبي 1'],      // CASE: owns two branches
            ['owner2', 'pharmacy_owner', 'مالك تجريبي 2'],
            ['owner3', 'pharmacy_owner', 'مالك تجريبي 3'],
            ['customer1', 'customer', 'عميل تجريبي 1'],
            ['customer2', 'customer', 'عميل تجريبي 2'],
        ];

        foreach ($people as $i => [$key, $role, $name]) {
            $this->users[$key] = DB::table('users')->insertGetId([
                'role_id' => $roles[$role],
                'city_id' => $city,
                'name' => $name,
                'email' => "{$key}@example.com",
                'phone' => sprintf('+2499000000%02d', $i + 1),
                'password' => $password,
                'email_verified_at' => now(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function seedPharmacies(): void
    {
        $cities = DB::table('cities')->get()->keyBy('name_en');

        // owner, city, name, latitude offset, longitude offset, review, operational, 24h
        $rows = [
            ['owner1', 'Khartoum', 'صيدلية النيل التجريبية', 0.0060, 0.0040, 'approved', 'operating', false],
            ['owner1', 'Omdurman', 'صيدلية النيل التجريبية - فرع أم درمان', 0.0050, -0.0060, 'approved', 'operating', false],
            ['owner2', 'Khartoum', 'صيدلية السلام التجريبية', -0.0120, 0.0090, 'approved', 'operating', true],
            ['owner2', 'Khartoum North', 'صيدلية بحري التجريبية', 0.0080, 0.0030, 'approved', 'operating', false],
            ['owner3', 'Port Sudan', 'صيدلية المرجان التجريبية', 0.0040, -0.0050, 'approved', 'operating', false],
            ['owner3', 'Wad Madani', 'صيدلية الجزيرة التجريبية', -0.0060, 0.0070, 'approved', 'operating', false],
            ['owner3', 'Omdurman', 'صيدلية الموردة التجريبية', -0.0110, 0.0080, 'approved', 'temporarily_closed', false],
            ['owner2', 'Port Sudan', 'صيدلية قيد المراجعة التجريبية', 0.0100, 0.0020, 'pending', 'operating', false],
            ['owner2', 'Wad Madani', 'صيدلية موقوفة التجريبية', 0.0030, -0.0040, 'suspended', 'operating', false],
        ];

        foreach ($rows as $i => [$owner, $city, $name, $dLat, $dLng, $review, $operational, $is24h]) {
            $id = DB::table('pharmacies')->insertGetId([
                'owner_id' => $this->users[$owner],
                'city_id' => $cities[$city]->id,
                'name_ar' => $name,
                'license_number' => sprintf('DEMO-%04d', $i + 1),
                'phone' => sprintf('+2499111111%02d', $i + 1),
                'address_ar' => 'عنوان تجريبي - '.$cities[$city]->name_ar,
                'latitude' => $cities[$city]->latitude + $dLat,
                'longitude' => $cities[$city]->longitude + $dLng,
                'review_status' => $review,
                'operational_status' => $operational,
                'is_24h' => $is24h,
                // Fresh, one day old, two days old, five days old ... for the trust badge.
                'stock_updated_at' => now()->subHours([2, 30, 5, 120, 10, 50, 200, 1, 1][$i]),
                'created_at' => now()->subMonths(3), 'updated_at' => now(),
            ]);
            $this->pharmacies[$i + 1] = $id;

            if ($review !== 'pending') {
                $this->review($id, 'pending', 'approved', null, 60);
            }
            if ($review === 'suspended') {
                $this->review($id, 'approved', 'suspended', 'ترخيص منتهي (بيانات تجريبية)', 5);
            }
            if (! $is24h) {
                $this->hours($id, $i + 1);
            }
        }
    }

    private function review(int $pharmacyId, string $from, string $to, ?string $reason, int $daysAgo): void
    {
        DB::table('pharmacy_reviews')->insert([
            'pharmacy_id' => $pharmacyId, 'admin_id' => $this->users['admin'],
            'from_status' => $from, 'to_status' => $to, 'reason' => $reason,
            'created_at' => now()->subDays($daysAgo),
        ]);
    }

    private function hours(int $pharmacyId, int $number): void
    {
        for ($day = 0; $day <= 6; $day++) {
            $periods = match (true) {
                $number === 2 => [['16:00', '02:00']],                      // CASE: closes after midnight
                $day === 5 => [['09:00', '11:30'], ['16:00', '22:00']],     // CASE: two periods on Friday
                default => [['08:00', '22:00']],
            };

            foreach ($periods as [$opens, $closes]) {
                DB::table('pharmacy_hours')->insert([
                    'pharmacy_id' => $pharmacyId, 'day_of_week' => $day,
                    'opens_at' => $opens, 'closes_at' => $closes,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    private function seedMedicines(): void
    {
        $ingredients = [
            'Paracetamol' => 'باراسيتامول', 'Caffeine' => 'كافيين', 'Amoxicillin' => 'أموكسيسيلين',
            'Clavulanic acid' => 'حمض الكلافولانيك', 'Ibuprofen' => 'إيبوبروفين', 'Metformin' => 'ميتفورمين',
            'Amlodipine' => 'أملوديبين', 'Omeprazole' => 'أوميبرازول', 'Salbutamol' => 'سالبوتامول',
            'Artemether' => 'أرتيميثير', 'Lumefantrine' => 'لوميفانترين', 'Azithromycin' => 'أزيثروميسين',
            'Loratadine' => 'لوراتادين', 'Diazepam' => 'ديازيبام',
        ];
        $ids = [];
        foreach ($ingredients as $en => $ar) {
            $ids[$en] = DB::table('active_ingredients')->insertGetId([
                'name_en' => $en, 'name_ar' => $ar, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // key => [arabic, english, form, pack, dispensing, [[ingredient, value, unit, per_ml]], deactivation reason]
        $rows = [
            'panadol' => ['بنادول', 'Panadol 500', 'tablet', '24 قرص', 'otc', [['Paracetamol', 500, 'mg']]],
            // CASE: alternative of Panadol, written as 0.5 g instead of 500 mg.
            'paracetamol' => ['باراسيتامول', 'Paracetamol 500 (generic)', 'tablet', '20 قرص', 'otc', [['Paracetamol', 0.5, 'g']]],
            // CASE: NOT an alternative of Panadol, it has a second ingredient.
            'panadol_extra' => ['بنادول إكسترا', 'Panadol Extra', 'tablet', '24 قرص', 'otc', [['Paracetamol', 500, 'mg'], ['Caffeine', 65, 'mg']]],
            // CASE: NOT an alternative of the tablets, other form and strength per volume.
            'paracetamol_syrup' => ['شراب باراسيتامول', 'Paracetamol Syrup', 'syrup', '100 مل', 'otc', [['Paracetamol', 120, 'mg', 5]]],
            'amoxil' => ['أموكسيل', 'Amoxil 500', 'capsule', '21 كبسولة', 'prescription', [['Amoxicillin', 500, 'mg']]],
            'amoxicillin' => ['أموكسيسيلين', 'Amoxicillin 500 (generic)', 'capsule', '20 كبسولة', 'prescription', [['Amoxicillin', 500, 'mg']]],
            // CASE: two active ingredients.
            'augmentin' => ['أوجمنتين', 'Augmentin 625', 'tablet', '14 قرص', 'prescription', [['Amoxicillin', 500, 'mg'], ['Clavulanic acid', 125, 'mg']]],
            'coartem' => ['كوارتم', 'Coartem 20/120', 'tablet', '24 قرص', 'prescription', [['Artemether', 20, 'mg'], ['Lumefantrine', 120, 'mg']]],
            'al_generic' => ['أرتيميثير ولوميفانترين', 'Artemether/Lumefantrine (generic)', 'tablet', '24 قرص', 'prescription', [['Lumefantrine', 120, 'mg'], ['Artemether', 20, 'mg']]],
            'brufen' => ['بروفين', 'Brufen 400', 'tablet', '30 قرص', 'otc', [['Ibuprofen', 400, 'mg']]],
            'glucophage' => ['جلوكوفاج', 'Glucophage 500', 'tablet', '50 قرص', 'prescription', [['Metformin', 500, 'mg']]],
            'norvasc' => ['نورفاسك', 'Norvasc 5', 'tablet', '30 قرص', 'prescription', [['Amlodipine', 5, 'mg']]],
            'losec' => ['لوسيك', 'Losec 20', 'capsule', '14 كبسولة', 'prescription', [['Omeprazole', 20, 'mg']]],
            'ventolin' => ['فنتولين بخاخ', 'Ventolin Inhaler', 'inhaler', '200 بخة', 'prescription', [['Salbutamol', 100, 'mcg']]],
            'zithromax' => ['زيثروماكس', 'Zithromax 500', 'tablet', '3 أقراص', 'prescription', [['Azithromycin', 500, 'mg']]],
            'claritine' => ['كلاريتين', 'Claritine 10', 'tablet', '10 أقراص', 'otc', [['Loratadine', 10, 'mg']]],
            // CASE: controlled medicine, never reserved and its quantity is never shown.
            'diazepam' => ['ديازيبام', 'Diazepam 5', 'tablet', '30 قرص', 'controlled', [['Diazepam', 5, 'mg']]],
            // CASE: switched off by the administration, with a reason.
            'old_brufen' => ['بروفين 200', 'Brufen 200', 'tablet', '30 قرص', 'otc', [['Ibuprofen', 200, 'mg']], 'أوقف من الدليل (بيانات تجريبية)'],
        ];

        $n = 0;
        foreach ($rows as $key => $row) {
            [$ar, $en, $form, $pack, $dispensing, $composition] = $row;
            $reason = $row[6] ?? null;
            $n++;

            $names = [];
            $parts = [];
            foreach ($composition as $c) {
                array_push($names, $c[0], $ingredients[$c[0]]);
                $parts[] = ['ingredient_id' => $ids[$c[0]], 'value' => $c[1], 'unit' => $c[2], 'per_ml' => $c[3] ?? null];
            }

            $id = DB::table('medicines')->insertGetId([
                'name_ar' => $ar, 'name_en' => $en, 'dosage_form' => $form, 'pack_size' => $pack,
                'barcode' => sprintf('200000000%04d', $n),           // 20... = in-store range, not a real product code
                'dispensing_type' => $dispensing,
                'search_text' => ArabicNormalizer::normalize(implode(' ', [$ar, $en, ...$names])),
                'composition_key' => CompositionKey::make($form, $parts),
                'is_active' => $reason === null,
                'deactivation_reason' => $reason,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ($parts as $p) {
                DB::table('medicine_ingredient')->insert([
                    'medicine_id' => $id, 'active_ingredient_id' => $p['ingredient_id'],
                    'strength_value' => $p['value'], 'strength_unit' => $p['unit'], 'per_volume_ml' => $p['per_ml'],
                ]);
            }
            $this->medicines[$key] = $id;
        }
    }

    private function seedInventory(): void
    {
        // pharmacy, medicine, price, [[batch, expires in days, quantity], ...]
        $rows = [
            // CASE: two valid batches and an expired one. Available must be 30 + 12 = 42.
            [1, 'panadol', 2500, [['PN-101', 25, 12], ['PN-102', 400, 30], ['PN-090', -10, 8]]],
            [1, 'amoxil', 6000, [['AX-11', 300, 3]]],                 // CASE: below the reorder level of 5
            [1, 'augmentin', 14500, [['AG-7', 200, 10]]],
            [1, 'brufen', 3200, [['BR-1', -3, 20]]],                  // CASE: only expired stock
            [1, 'diazepam', 4000, [['DZ-1', 300, 15]]],
            [2, 'panadol', 2700, [['PN-201', 350, 6]]],
            [2, 'paracetamol', 1500, [['PC-1', 500, 60]]],
            [2, 'coartem', 9000, [['CO-1', 50, 9]]],                  // CASE: expires within 60 days
            [2, 'norvasc', 7000, [['NV-1', 250, 25]]],
            [3, 'coartem', 9500, [['CO-2', 260, 1]]],                 // CASE: the last box is on hold
            [3, 'al_generic', 6500, [['AL-1', 300, 40]]],
            [3, 'panadol_extra', 3100, [['PE-1', 280, 18]]],
            [3, 'old_brufen', 2000, [['OB-1', 300, 10]]],             // CASE: medicine switched off
            [3, 'ventolin', 12000, [['VN-1', 330, 4]]],
            [4, 'glucophage', 5200, [['GL-1', 410, 35]]],
            [4, 'losec', 8000, [['LS-1', 120, 0]]],                   // CASE: zero quantity
            [4, 'amoxicillin', 4200, [['AM-1', 190, 22]]],
            [5, 'panadol', 2600, [['PN-501', 365, 50]]],
            [5, 'coartem', 9200, [['CO-5', 230, 14]]],
            [5, 'zithromax', 11000, [['ZT-1', 210, 7]]],
            [6, 'paracetamol_syrup', 2300, [['PS-1', 150, 16]]],
            [6, 'claritine', 3900, [['CL-1', 420, 11]]],
            [7, 'panadol', 2400, [['PN-701', 300, 40]]],              // CASE: pharmacy temporarily closed
            [8, 'panadol', 2000, [['PN-801', 300, 40]]],              // CASE: pharmacy not approved yet
            [9, 'panadol', 1900, [['PN-901', 300, 40]]],              // CASE: pharmacy suspended
        ];

        $owners = DB::table('pharmacies')->pluck('owner_id', 'id');
        $updated = DB::table('pharmacies')->pluck('stock_updated_at', 'id');
        $n = 0;

        foreach ($rows as [$pharmacy, $medicine, $price, $batches]) {
            $pharmacyId = $this->pharmacies[$pharmacy];
            $itemId = DB::table('pharmacy_medicine')->insertGetId([
                'pharmacy_id' => $pharmacyId, 'medicine_id' => $this->medicines[$medicine], 'price' => $price,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ($batches as [$number, $days, $quantity]) {
                // Received 5 more than remain, then dispensed 5 in small sales: every batch has a real history.
                $batchId = DB::table('stock_batches')->insertGetId([
                    'pharmacy_medicine_id' => $itemId, 'batch_number' => $number,
                    'expiry_date' => now()->addDays($days)->toDateString(), 'quantity' => $quantity,
                    'created_at' => now()->subDays(40), 'updated_at' => now(),
                ]);
                $this->movement($itemId, $batchId, $owners[$pharmacyId], 'stock_in', 0, $quantity + 5, 40);

                // The last sale is never newer than the last update of the pharmacy, and expired boxes were not sold.
                $last = $days < 0 ? 20 : (int) ceil((now()->getTimestamp() - strtotime((string) $updated[$pharmacyId])) / 86400) + $n % 3;
                $left = $quantity + 5;
                foreach ([[1, $last + 5 + $n % 6], [2, $last + 2 + $n % 2], [2, $last]] as [$units, $daysAgo]) {
                    $this->movement($itemId, $batchId, $owners[$pharmacyId], 'dispense', $left, $left - $units, $daysAgo);
                    $left -= $units;
                }
                $n++;
            }
        }
    }

    private function movement(int $itemId, int $batchId, int $userId, string $type, int $before, int $after, int $daysAgo): void
    {
        DB::table('inventory_logs')->insert([
            'pharmacy_medicine_id' => $itemId, 'stock_batch_id' => $batchId, 'user_id' => $userId,
            'type' => $type, 'source' => 'manual',
            'quantity_before' => $before, 'quantity_after' => $after, 'quantity_change' => $after - $before,
            'created_at' => now()->subDays($daysAgo),
        ]);
    }

    private function seedReservations(): void
    {
        // code, customer, pharmacy, medicine, quantity, status, expires in minutes, closed minutes ago
        $rows = [
            ['DEMO0001', 'customer1', 3, 'coartem', 1, 'active', 90, null],        // CASE: holds the last box
            // CASE: time is over but the scheduler has not run. It must not count as held.
            ['DEMO0002', 'customer2', 1, 'augmentin', 2, 'active', -30, null],
            ['DEMO0003', 'customer1', 1, 'augmentin', 1, 'active', 60, null],
            ['DEMO0004', 'customer2', 5, 'coartem', 1, 'cancelled', -300, 350],
            ['DEMO0005', 'customer1', 2, 'norvasc', 1, 'expired', -1500, 1499],
        ];

        foreach ($rows as [$code, $customer, $pharmacy, $medicine, $quantity, $status, $minutes, $closedAgo]) {
            $item = DB::table('pharmacy_medicine')
                ->where('pharmacy_id', $this->pharmacies[$pharmacy])
                ->where('medicine_id', $this->medicines[$medicine])
                ->first();
            $expires = now()->addMinutes($minutes);

            $id = DB::table('reservations')->insertGetId([
                'code' => $code, 'customer_id' => $this->users[$customer], 'pharmacy_medicine_id' => $item->id,
                'quantity' => $quantity, 'unit_price' => $item->price, 'status' => $status,
                'expires_at' => $expires,
                'closed_at' => $closedAgo === null ? null : now()->subMinutes($closedAgo),
                'closed_by' => $status === 'cancelled' ? $this->users[$customer] : null,
                'cancel_reason' => $status === 'cancelled' ? 'ألغاه العميل' : null,
                'created_at' => $expires->copy()->subHours(2), 'updated_at' => now(),
            ]);

            $this->hold($item->id, $id, $this->users[$customer], 'hold', $quantity, $expires->copy()->subHours(2));
            if ($closedAgo !== null) {
                $by = $status === 'cancelled' ? $this->users[$customer] : null;      // null = the system
                $this->hold($item->id, $id, $by, 'release', -$quantity, now()->subMinutes($closedAgo));
            }
        }
    }

    private function hold(int $itemId, int $reservationId, ?int $userId, string $type, int $change, $at): void
    {
        DB::table('inventory_logs')->insert([
            'pharmacy_medicine_id' => $itemId, 'reservation_id' => $reservationId, 'user_id' => $userId,
            'type' => $type, 'source' => $userId === null ? 'system' : 'reservation',
            'held_change' => $change, 'created_at' => $at,
        ]);
    }

    private function seedCrm(): void
    {
        $city = DB::table('cities')->where('name_en', 'Khartoum')->value('id');

        DB::table('availability_requests')->insert([
            'customer_id' => $this->users['customer2'], 'medicine_id' => $this->medicines['brufen'], 'city_id' => $city,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('customer_interactions')->insert([
            'pharmacy_id' => $this->pharmacies[1], 'customer_id' => $this->users['customer1'],
            'handled_by' => $this->users['owner1'], 'type' => 'complaint', 'channel' => 'phone',
            'subject' => 'السعر في التطبيق يختلف عن الصيدلية', 'status' => 'open',
            'follow_up_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Two weeks of ordinary searches, so the chart of the administration has something to show.
        foreach ([5, 7, 6, 9, 8, 4, 6, 10, 9, 12, 11, 8, 13, 12] as $i => $times) {
            for ($k = 0; $k < $times; $k++) {
                $found = $k % 4 !== 3;
                $term = $found ? ['بنادول', 'أموكسيل', 'كوارتم', 'بروفين'][($i + $k) % 4] : ['انسولين', 'سيفترياكسون'][$i % 2];
                DB::table('search_logs')->insert([
                    'term' => $term, 'normalized_term' => ArabicNormalizer::normalize($term), 'medicine_id' => null,
                    'city_id' => $city, 'results_count' => $found ? 2 : 0,
                    'created_at' => now()->subDays(13 - $i)->subMinutes($k * 7),
                ]);
            }
        }

        // Searches with no result are what the demand report is built from.
        foreach (['انسولين' => 6, 'بنادول' => 9, 'كوارتيم' => 4] as $term => $times) {
            for ($i = 0; $i < $times; $i++) {
                DB::table('search_logs')->insert([
                    'term' => $term, 'normalized_term' => ArabicNormalizer::normalize($term),
                    'medicine_id' => $term === 'بنادول' ? $this->medicines['panadol'] : null,
                    'city_id' => $city, 'results_count' => $term === 'بنادول' ? 2 : 0,
                    'created_at' => now()->subHours($i * 7),
                ]);
            }
        }
    }

    private function seedSuppliers(): void
    {
        foreach (['مورد تجريبي أ' => 4300, 'مورد تجريبي ب' => 4100] as $name => $price) {
            $supplier = DB::table('suppliers')->insertGetId([
                'name' => $name, 'phone' => '+249922222222', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('supplier_prices')->insert([
                'supplier_id' => $supplier, 'medicine_id' => $this->medicines['amoxil'], 'price' => $price,
                'min_quantity' => 10, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
