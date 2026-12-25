<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Quantities and states change only through app/Services, so nothing is fillable. */
class Reservation extends Model
{
    protected $guarded = ['*'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(PharmacyMedicine::class, 'pharmacy_medicine_id');
    }
}
