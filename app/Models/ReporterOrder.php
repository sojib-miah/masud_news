<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReporterOrder extends Model
{
    protected $fillable = [
        'user_id',
        'order_number',
        'name',
        'email',
        'phone',
        'delivery_type',
        'shop_id',
        'payment_method',
        'subtotal',
        'delivery_charge',
        'total',
        'balance_used',
        'stock_money_used',
        'status',
    ];

    protected $appends = ['status_label', 'status_color'];

    public function items()
    {
        return $this->hasMany(ReporterOrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'processing' => 'প্রসেসিং',
            'delivered' => 'ডেলিভার হয়েছে',
            'canceled' => 'বাতিল',
            default => ucfirst($this->status),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'processing' => 'amber',
            'delivered' => 'green',
            'canceled' => 'red',
            default => 'slate',
        };
    }
}