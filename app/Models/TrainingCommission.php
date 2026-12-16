<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingCommission extends Model
{
    protected $fillable = [
        'enrollment_id',
        'referrer_id',
        'buyer_id',
        'purchase_amount',
        'commission_rate',
        'commission_amount',
        'status',
    ];

    protected $casts = [
        'purchase_amount' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
    ];

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function enrollment()
    {
        return $this->belongsTo(TrainingAccess::class, 'enrollment_id');
    }
}
