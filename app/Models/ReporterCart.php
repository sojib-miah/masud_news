<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReporterCart extends Model
{
    protected $fillable = ['user_id', 'package_id', 'quantity'];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getLineTotalAttribute(): int
    {
        $price = $this->package?->discount_price ?? $this->package?->price ?? 0;
        return (int) $price * $this->quantity;
    }
}