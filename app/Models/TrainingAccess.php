<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingAccess extends Model
{
    protected $fillable = [
        'user_id',
        'student_uid',
        'amount',
        'payment_method',
        'transaction_id',
        'payment_screenshot',
        'status',
        'admin_note',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
