<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use App\Models\Footer;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class IdCardController extends Controller
{
    public function idCard()
    {
        $user = Auth::user();
        $isApprovedIdCard = $user->reporterProfile?->is_idcard == 1;

        if (!$isApprovedIdCard) {
            return redirect()
                ->route('dashboard.reporter')
                ->with('modal', [
                    'type' => 'warning',
                    'title' => 'আইডি কার্ড প্রয়োজন',
                    'message' => 'আপনি আইডি কার্ড পাননি। অনুগ্রহ করে অ্যাডমিনের সাথে যোগাযোগ করুন। 01320991356',
                ]);
        }

        return Inertia::render('FrontEnd/Dashboard/Reporter/IdCard');
    }

    public function verifyPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => ['required', 'string', 'size:4'],
        ]);

        $user = Auth::user();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'আপনি লগইন করা নেই।',], 401);
        }

        $phone = (string) ($user->phone ?? '');
        $last4 = substr(preg_replace('/\D/', '', $phone), -4);

        if ($validated['pin'] !== $last4) {
            return response()->json([
                'success' => false,
                'message' => 'ভুল পিন। আপনার ফোন নম্বরের শেষ ৪ ডিজিট দিন।',
            ], 422);
        }

        // Build the public profile URL — used in the QR code
        $profileUrl = route('our.reporter.detail', ['user' => $user->id]);

        // Generate QR as base64 PNG (so the frontend can show it inline)
        $qrSvg = QrCode::format('svg')->size(220)->margin(1)->errorCorrection('H')->generate($profileUrl);
        $qrBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);

        // Footer (company info) + site settings (logo)
        $footer = Footer::first();
        $site = SiteSetting::first();

        return response()->json([
            'success' => true,
            'card' => [
                'name' => $user->name,
                'designation' => $user->reporterProfile?->reporter_type_name ?? 'Staff Reporter',
                'id_no' => 'BNT-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
                'phone' => $user->phone,
                'blood_group' => $user->reporterProfile?->blood_group
                    ?? '—',
                'photo' => $user->image
                    ? asset('storage/' . $user->image)
                    : asset('/images/default.jpg'),
                'issued' => now()->format('d M Y'),
            ],
            'company' => [
                'logo' => $site && $site->logo
                    ? asset('storage/' . $site->logo)
                    : null,
                'phone' => $footer->phone1 ?? '',
                'email' => $footer->email ?? '',
                'web' => $footer->web1 ?? '',
                'copy' => $footer->copy ?? '',
                'address' => $footer->ban ?? '',
            ],
            'qr' => $qrBase64,
            'profile_url' => $profileUrl,
        ]);
    }
}
