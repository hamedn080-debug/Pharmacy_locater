<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    /** Several medicines share an Arabic name, so every list also shows the English one with its strength. */
    public const LABEL = "CONCAT(m.name_ar, ' (', m.name_en, ')') AS medicine";

    protected $guarded = ['id'];
}
