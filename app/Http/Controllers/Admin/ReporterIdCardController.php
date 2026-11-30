<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Footer;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ReporterIdCardController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/IdCard/Index');
    }

    /**
     * Admin searches a reporter by phone last-4 digits.
     * Returns the SAME response shape your existing reporter page uses:
     * { card, company, qr, profile_url }
     */
    public function verifyPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => ['required', 'string', 'size:4'],
        ]);

        $pin = preg_replace('/\D/', '', $validated['pin']);

        // Find reporter whose phone ends with the 4 digits
        $reporter = User::query()
            ->where('phone', 'like', "%{$pin}")
            ->where(function ($q) {
                $q->where('role', 'reporter')
                    ->orWhereHas('roles', fn($r) => $r->where('name', 'reporter'));
            })
            ->with(['reporterProfile'])
            ->latest('id')
            ->first();

        if (!$reporter) {
            return response()->json([
                'success' => false,
                'message' => 'এই ফোন নম্বরের শেষ ৪ ডিজিটের কোনো রিপোর্টার পাওয়া যায়নি।',
            ], 404);
        }

        // Build the public profile URL — used in the QR code
        $profileUrl = route('our.reporter.detail', ['user' => $reporter->id]);

        // QR as base64 SVG (identical to reporter page)
        $qrSvg = QrCode::format('svg')
            ->size(220)
            ->margin(1)
            ->errorCorrection('H')
            ->generate($profileUrl);
        $qrBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);

        // Footer (company info) + site settings (logo)
        $footer = Footer::first();
        $site = SiteSetting::first();

        return response()->json([
            'success' => true,
            'card' => [
                'name' => $reporter->name,
                'designation' => $reporter->reporterProfile?->reporter_type_name ?? 'Staff Reporter',
                'id_no' => 'BNT-' . str_pad((string) $reporter->id, 4, '0', STR_PAD_LEFT),
                'phone' => $reporter->phone,
                'blood_group' => $reporter->reporterProfile?->blood_group ?? '—',
                'photo' => $reporter->image
                    ? asset('storage/' . $reporter->image)
                    : asset('/images/default.jpg'),
                'issued' => now()->format('d M Y'),
            ],
            'company' => [
                'logo' => $site && $site->logo ? asset('storage/' . $site->logo) : null,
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
