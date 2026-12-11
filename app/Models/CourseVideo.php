<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseVideo extends Model
{
    protected $fillable = [
        'course_id',
        'title',
        'description',
        'video_path',
        'thumbnail',
        'duration',
        'sort_order',
        'is_preview',
        'status',
    ];

    protected $casts = [
        'is_preview' => 'boolean',
        'status' => 'boolean',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
