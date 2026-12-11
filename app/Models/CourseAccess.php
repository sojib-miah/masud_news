<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseAccess extends Model
{
    protected $fillable = ['user_id', 'course_id', 'granted_at', 'expires_at'];

    protected $casts = [
        'granted_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
