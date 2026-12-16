<?php

namespace App\Services;

use App\Models\TrainingAccess;
use App\Models\TrainingCommission;
use App\Models\TrainingReferral;
use App\Models\TrainingSetting;

class TrainingCommissionService
{
    public function credit(TrainingAccess $access): void
    {
        // Find the buyer's direct referrer.
        $referral = TrainingReferral::where(
            'user_id',
            $access->user_id
        )->first();

        if (!$referral || !$referral->referred_by) {
            return;
        }

        $referrerId = $referral->referred_by;

        // Referrer must also have approved Training access.
        $referrerIsApproved = TrainingAccess::where(
            'user_id',
            $referrerId
        )->where('status', 'approved')->exists();

        if (!$referrerIsApproved) {
            return;
        }

        $setting = TrainingSetting::first();

        $rate = $setting?->commission_rate ?? 10;

        $commission = round(
            (float) $access->amount * ((float) $rate / 100),
            2
        );

        if ($commission <= 0) {
            return;
        }

        // Database unique constraint prevents duplicate commission.
        TrainingCommission::firstOrCreate(
            [
                'enrollment_id' => $access->id,
            ],
            [
                'referrer_id' => $referrerId,
                'buyer_id' => $access->user_id,
                'purchase_amount' => $access->amount,
                'commission_rate' => $rate,
                'commission_amount' => $commission,
                'status' => 'credited',
            ]
        );
    }
}