<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrainingAccess;
use App\Models\TrainingSetting;
use App\Services\TrainingCommissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class TrainingAdminController extends Controller
{
    public function index()
    {
        $requests = TrainingAccess::with('user')
            ->latest()
            ->paginate(20);

        return Inertia::render('Admin/Training/Index', [
            'requests' => $requests,
        ]);
    }

    public function approve(TrainingAccess $trainingAccess, TrainingCommissionService $commissionService)
    {
        DB::transaction(function () use ($trainingAccess, $commissionService) {
            $access = TrainingAccess::whereKey($trainingAccess->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($access->status === 'approved') {
                return;
            }

            if ($access->status !== 'pending') {
                abort(422, 'Only pending requests can be approved.');
            }

            $access->update([
                'status' => 'approved',
                'approved_at' => now(),
            ]);

            $commissionService->credit($access);
        });

        return back()->with('status', 'Training approved successfully.');
    }

    public function reject(Request $request, TrainingAccess $trainingAccess)
    {
        $validated = $request->validate([
            'admin_note' => 'nullable|string|max:1000',
        ]);

        if ($trainingAccess->status === 'approved') {
            return back()->withErrors([
                'training' => 'An approved request cannot be rejected.'
            ]);
        }

        $trainingAccess->update([
            'status' => 'rejected',
            'admin_note' => $validated['admin_note'] ?? null,
        ]);

        return back()->with('status', 'Training request rejected.');
    }

    public function settings()
    {
        $setting = TrainingSetting::first();

        return Inertia::render('Admin/Training/Settings', [
            'setting' => $setting,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'training_fee' => 'required|numeric|min:0',
            'commission_rate' => 'required|numeric|min:0|max:100',
            'iframe_key' => 'required|string|max:255',
            'is_active' => 'required|boolean',
        ]);

        $setting = TrainingSetting::first();

        if ($setting) {
            $setting->update($validated);
        } else {
            TrainingSetting::create($validated);
        }

        return back()->with('status', 'Training settings updated.');
    }

    public function screenshot(TrainingAccess $trainingAccess)
    {
        abort_unless(
            $trainingAccess->payment_screenshot &&
            Storage::disk('local')->exists(
                $trainingAccess->payment_screenshot
            ),
            404
        );

        return Storage::disk('local')->response(
            $trainingAccess->payment_screenshot
        );
    }
}