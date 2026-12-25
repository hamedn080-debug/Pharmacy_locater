<?php

namespace App\Services;

use App\Support\ArabicNormalizer;
use App\Support\FuzzyMatcher;
use Illuminate\Support\Facades\DB;

/** Finds medicines from a name, an ingredient or a barcode, even when misspelled. */
class MedicineSearch
{
    /** @return array<int, object> best match first, each with ->score */
    public function find(string $term): array
    {
        $normalized = ArabicNormalizer::normalize($term);
        if (mb_strlen($normalized) < 2) {
            return [];
        }

        $digits = str_replace(' ', '', $normalized);
        if (preg_match('/^\d{8,20}$/', $digits)) {
            $exact = DB::select('SELECT * FROM medicines WHERE barcode = ? AND is_active = true', [$digits]);
            array_walk($exact, static fn ($m) => $m->score = 1.0);

            return $exact;
        }

        $ranked = $this->rank($normalized, $this->candidates($normalized));

        // A misspelling can share no letter pair with the right name. Then compare with everything.
        return $ranked !== [] ? $ranked : $this->rank($normalized, $this->all());
    }

    /**
     * Same ingredients, strengths and dosage form.
     *
     * @param  array<int, object>  $medicines
     * @return array<int, object>
     */
    public function alternatives(array $medicines): array
    {
        if ($medicines === []) {
            return [];
        }
        $keys = array_values(array_unique(array_map(static fn ($m) => $m->composition_key, $medicines)));
        $ids = array_map(static fn ($m) => $m->id, $medicines);

        return DB::select(
            'SELECT * FROM medicines WHERE is_active = true AND composition_key IN ('.$this->marks($keys).')
              AND id NOT IN ('.$this->marks($ids).') ORDER BY name_en',
            [...$keys, ...$ids]
        );
    }

    /** @param array<int, object> $candidates */
    private function rank(string $normalized, array $candidates): array
    {
        $found = [];
        foreach ($candidates as $medicine) {
            $medicine->score = FuzzyMatcher::score($normalized, $medicine->search_text);
            if ($medicine->score >= (float) config('pharmaconnect.search.min_score')) {
                $found[] = $medicine;
            }
        }
        usort($found, static fn ($a, $b) => [$b->score, $a->name_en] <=> [$a->score, $b->name_en]);

        // When something matches almost exactly, weak guesses are only noise.
        if ($found !== [] && $found[0]->score >= 0.95) {
            $found = array_values(array_filter($found, static fn ($m) => $m->score >= 0.90));
        }

        return array_slice($found, 0, (int) config('pharmaconnect.search.max_medicines'));
    }

    private function candidates(string $normalized): array
    {
        if (DB::getDriverName() !== 'mysql') {
            return $this->all();
        }

        return DB::select(
            'SELECT *, MATCH(search_text) AGAINST(? IN NATURAL LANGUAGE MODE) AS relevance
               FROM medicines WHERE is_active = true AND MATCH(search_text) AGAINST(? IN NATURAL LANGUAGE MODE)
              ORDER BY relevance DESC LIMIT 150',
            [$normalized, $normalized]
        );
    }

    private function all(): array
    {
        return DB::select('SELECT * FROM medicines WHERE is_active = true');
    }

    private function marks(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }
}
