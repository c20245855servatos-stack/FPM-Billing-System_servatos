<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GlobalSetting extends Model
{
    protected $fillable = ['tax_rate'];

    protected $casts = [
        'tax_rate' => 'decimal:4',
    ];
}
