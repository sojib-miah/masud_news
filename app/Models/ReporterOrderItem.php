<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReporterOrderItem extends Model
{
    protected $fillable = [
        'reporter_order_id',
        'package_id',
        'package_name',
        'price',
        'quantity',
        'line_total',
    ];

    public function order()
    {
        return $this->belongsTo(ReporterOrder::class, 'reporter_order_id');
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }
}