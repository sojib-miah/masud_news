<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'description',
        'thumbnail',
        'price',
        'preview_count',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'status' => 'boolean',
    ];

    public function videos()
    {
        return $this->hasMany(CourseVideo::class)->orderBy('sort_order')->orderBy('id');
    }

    public function purchases()
    {
        return $this->hasMany(CoursePurchase::class);
    }

    public function accesses()
    {
        return $this->hasMany(CourseAccess::class);
    }
}
