<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Two medicines are scientific alternatives only when they have the same active
 * ingredients, the same strength of each, and the same dosage form. This class
 * turns those three facts into one value that can be indexed and compared.
 *
 * It says "same composition", never "safe to replace": the interface must always
 * tell the patient to ask a pharmacist or a doctor.
 */
final class CompositionKey
{
    private const TO_MG = ['mg' => 1, 'g' => 1000, 'mcg' => 0.001];

    /**
     * @param  array<int, array{ingredient_id: int, value: float|int|string, unit: string, per_ml?: float|int|string|null}>  $ingredients
     */
    public static function make(string $dosageForm, array $ingredients): string
    {
        if ($ingredients === []) {
            throw new InvalidArgumentException('A medicine needs at least one active ingredient.');
        }

        $parts = array_map(static function (array $item): string {
            $value = (float) $item['value'];
            $unit = $item['unit'];

            if (isset(self::TO_MG[$unit])) {          // 1 g and 1000 mg are the same strength
                $value *= self::TO_MG[$unit];
                $unit = 'mg';
            }

            if (! empty($item['per_ml'])) {            // 120 mg / 5 ml = 24 mg / ml
                $value /= (float) $item['per_ml'];
                $unit .= '/ml';
            }

            return sprintf('%d:%.6F:%s', $item['ingredient_id'], $value, $unit);
        }, $ingredients);

        sort($parts);

        return hash('sha256', $dosageForm.'|'.implode('|', $parts));
    }
}
