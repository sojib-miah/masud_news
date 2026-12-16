<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingReferral extends Model
{
    protected $fillable = [
        'user_id',
        'referral_code',
        'referred_by',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public static function createForUser(User $user): self
    {
        return self::firstOrCreate(
            ['user_id' => $user->id],
            ['referral_code' => strtoupper(bin2hex(random_bytes(6)))]
        );
    }
}
