<?php

namespace App\Http\Controllers;

use App\Models\TrainingAccess;
use App\Models\TrainingReferral;
use App\Models\TrainingSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TrainingController extends Controller
{
    public function index(Request $request)
    {
        if ($request->filled('ref')) {
            $referral = TrainingReferral::where(
                'referral_code',
                $request->ref
            )->first();

            if ($referral && $referral->user_id !== Auth::id()) {
                // Do not overwrite an existing referral attribution.
                $existing = TrainingReferral::where(
                    'user_id',
                    Auth::id()
                )->first();

                if (!$existing) {
                    session(['training_ref' => $request->ref]);
                }
            }
        }

        $user = Auth::user();

        $access = TrainingAccess::where(
            'user_id',
            $user->id
        )->first();

        $setting = TrainingSetting::first();

        $referral = TrainingReferral::where(
            'user_id',
            $user->id
        )->first();

        // Give approved users their own referral code.
        if ($access?->status === 'approved') {
            $referral = TrainingReferral::createForUser($user);
        }

        $wallet = $user->trainingCommissions()
            ->where('status', 'credited')
            ->sum('commission_amount');

        $referralCount = $referral
            ? TrainingReferral::where(
                'referred_by',
                $user->id
            )->count()
            : 0;

        $commissionHistory = $user->trainingCommissions()
            ->with('buyer:id,name,email')
            ->where('status', 'credited')
            ->latest()
            ->paginate(10);

        return Inertia::render('FrontEnd/Training/Index', [
            'access' => $access,
            'fee' => (int) $setting?->training_fee ?? 1000,
            'isActive' => $setting?->is_active ?? false,
            'referralLink' => $referral
                ? url('/training?ref=' . $referral->referral_code)
                : null,
            'wallet' => $wallet,
            'totalCommission' => $wallet,
            'referralCount' => $referralCount,
            'commissionHistory' => $commissionHistory,
        ]);
    }

    public function apply(Request $request)
    {
        $user = Auth::user();

        $setting = TrainingSetting::first();

        if (!$setting || !$setting->is_active) {
            return back()->withErrors([
                'training' => 'Training is currently unavailable.'
            ]);
        }

        if (TrainingAccess::where('user_id', $user->id)->exists()) {
            return back()->withErrors([
                'training' => 'You have already submitted a Training request.'
            ]);
        }

        $validated = $request->validate([
            'payment_method' => 'required|in:cod,bkash,nagad,rocket',
            'transaction_id' => 'nullable|string|max:100',
            'payment_screenshot' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($validated['payment_method'] !== 'cod' && empty($validated['transaction_id'])) {
            return back()->withErrors([
                'transaction_id' => 'Transaction ID is required.'
            ]);
        }

        if ($validated['payment_method'] !== 'cod' && !$request->hasFile('payment_screenshot')) {
            return back()->withErrors([
                'payment_screenshot' => 'Payment screenshot is required.'
            ]);
        }

        $screenshot = null;

        if ($request->hasFile('payment_screenshot')) {
            $screenshot = $request->file('payment_screenshot')
                ->store('training-payments', 'local');
        }

        $studentUid = (string) Str::uuid();

        $access = TrainingAccess::create([
            'user_id' => $user->id,
            'student_uid' => $studentUid,
            'amount' => $setting->training_fee,
            'payment_method' => $validated['payment_method'],
            'transaction_id' => $validated['transaction_id'] ?? null,
            'payment_screenshot' => $screenshot,
            'status' => 'pending',
        ]);

        // Save the referrer only once.
        if (!TrainingReferral::where('user_id', $user->id)->exists()) {
            $refCode = session('training_ref');

            $referrer = $refCode
                ? TrainingReferral::where('referral_code', $refCode)->first()
                : null;

            TrainingReferral::create([
                'user_id' => $user->id,
                'referral_code' => strtoupper(Str::random(12)),
                'referred_by' => (
                    $referrer && $referrer->user_id !== $user->id
                ) ? $referrer->user_id : null,
            ]);
        }

        session()->forget('training_ref');

        return redirect()->route('training.index')
            ->with('status', 'Your Training request has been submitted. Please wait for Admin approval.');
    }

    public function classroom()
    {
        $user = Auth::user();

        $access = TrainingAccess::where('user_id', $user->id)->where('status', 'approved')->firstOrFail();

        $setting = TrainingSetting::firstOrFail();

        $iframeUrl = 'https://www.platinaspark.com/embed/academy/all?key='
            . urlencode($setting->iframe_key)
            . '&student=' . urlencode($access->student_uid);

        return Inertia::render('FrontEnd/Training/Classroom', [
            'iframeUrl' => $iframeUrl,
        ]);
    }
}