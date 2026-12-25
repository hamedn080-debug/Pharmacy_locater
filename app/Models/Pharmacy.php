<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// review_status and owner_id are deliberately not fillable: only the administration
// approves a pharmacy, and it never changes hands through a form.
#[Fillable([
    'city_id', 'name_ar', 'name_en', 'license_number', 'phone', 'whatsapp',
    'address_ar', 'latitude', 'longitude', 'operational_status', 'is_24h',
])]
class Pharmacy extends Model
{
    protected function casts(): array
    {
        return ['is_24h' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];
    }

    public function hours(): HasMany
    {
        return $this->hasMany(PharmacyHour::class)->orderBy('day_of_week')->orderBy('opens_at');
    }
}
