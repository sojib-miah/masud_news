<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingSetting extends Model
{
    protected $fillable = [
        'training_fee',
        'commission_rate',
        'iframe_key',
        'is_active',
    ];

    protected $casts = [
        'training_fee' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
