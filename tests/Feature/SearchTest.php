<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SearchTest extends TestCase
{
    private function search(string $term, string $more = ''): array
    {
        return $this->getJson('/api/v1/search?q='.rawurlencode($term).$more)->assertOk()->json();
    }

    public function test_a_misspelled_arabic_name_finds_the_medicine(): void
    {
        $data = $this->search('بندول');

        $this->assertContains('Panadol 500', array_column($data['medicines'], 'name_en'));
        $this->assertNotEmpty($data['offers']);
    }

    public function test_pharmacies_that_are_pending_suspended_or_closed_never_appear(): void
    {
        $found = array_column($this->search('Panadol', '&available_only=0')['offers'], 'pharmacy_id');

        $this->assertContains(1, $found);
        $this->assertSame([], array_values(array_intersect($found, [7, 8, 9])));
        $this->getJson('/api/v1/pharmacies/8')->assertNotFound();
    }

    public function test_expired_boxes_are_not_offered(): void
    {
        // Pharmacy 1 has 20 boxes of Brufen 400 and all of them have expired.
        $this->assertNotContains($this->offer('Brufen 400', 1), array_column($this->search('Brufen')['offers'], 'offer_id'));
    }

    public function test_an_alternative_has_the_same_ingredient_and_strength(): void
    {
        $data = $this->search('Coartem');

        $this->assertSame(['Artemether/Lumefantrine (generic)'], array_column($data['alternatives'], 'name_en'));
    }

    public function test_a_weak_match_is_a_question_and_not_an_answer(): void
    {
        $data = $this->search('انسولين');           // not in the catalogue; looks a little like Ventolin

        $this->assertSame([], $data['medicines']);
        $this->assertSame([], $data['offers']);
        $this->assertNotEmpty($data['did_you_mean']);
    }

    public function test_the_quantity_of_a_controlled_medicine_is_not_published(): void
    {
        $offer = $this->search('Diazepam')['offers'][0];

        $this->assertSame('ask', $offer['level']);
        $this->assertNull($offer['available']);
        $this->assertFalse($offer['can_reserve']);
    }

    public function test_searches_are_logged_without_the_person_and_filters_are_not_counted_again(): void
    {
        $this->actingAs($this->user('customer1'));
        $before = DB::table('search_logs')->count();
        $this->search('zzzzzz');
        $this->search('zzzzzz', '&refine=1&open_now=1');

        $this->assertSame($before + 1, DB::table('search_logs')->count());
        $row = (array) DB::table('search_logs')->orderByDesc('id')->first();
        $this->assertSame(0, (int) $row['results_count']);
        $this->assertArrayNotHasKey('user_id', $row);
    }

    public function test_the_first_screen_shows_one_ordinary_medicine_per_open_pharmacy(): void
    {
        $data = $this->getJson('/api/v1/nearby')->assertOk()->json();
        $shops = array_column($data['offers'], 'pharmacy_id');

        $this->assertNotEmpty($shops);
        $this->assertSame(count($shops), count(array_unique($shops)));
        $this->assertSame([], array_values(array_intersect($shops, [7, 8, 9])));
        $this->assertSame(['otc'], array_values(array_unique(array_column($data['medicines'], 'dispensing'))));
    }

    public function test_nearest_first(): void
    {
        $data = $this->search('Panadol', '&lat=15.4887&lng=32.5689');
        $distances = array_map(fn ($o) => $data['pharmacies'][$o['pharmacy_id']]['distance_km'], $data['offers']);
        $sorted = $distances;
        sort($sorted);

        $this->assertSame($sorted, $distances);
    }
}
