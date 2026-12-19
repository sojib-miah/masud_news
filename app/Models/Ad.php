<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ad extends Model
{
    protected $table = 'ads';

    protected $fillable = [
        'title',
        'image',
        'link',
        'status',
        'position'
    ];

    protected $casts = [
        'status' => 'string',
    ];

    /**
     * Full URL to the uploaded image.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }
        // Stored path is like "images/ads/xyz.jpg" on the public disk
        return asset('storage/' . $this->image);
    }

    protected $appends = ['image_url'];
}
