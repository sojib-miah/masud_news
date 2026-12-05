<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Package extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'discount_price',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
    ];

    protected $appends = ['cover_image'];

    protected static function booted(): void
    {
        static::creating(function ($pkg) {
            if (empty($pkg->slug)) {
                $pkg->slug = Str::slug($pkg->name) . '-' . time();
            }
        });
    }

    public function images()
    {
        return $this->hasMany(PackageImage::class);
    }

    public function items()
    {
        return $this->hasMany(PackageItem::class);
    }

    public function getCoverImageAttribute(): ?string
    {
        $img = $this->images()->first();
        return $img ? asset('storage/' . $img->image) : null;
    }
}
