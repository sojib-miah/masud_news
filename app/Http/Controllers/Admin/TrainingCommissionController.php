<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrainingCommission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TrainingCommissionController extends Controller
{
    /**
     * List all commissions for a specific user.
     * GET /admin/training-commissions/user/{user}
     */
    public function userCommissions(User $user)
    {
        $commissions = TrainingCommission::with([
            'buyer:id,name,email,phone',
            'referrer:id,name,email,phone',
        ])
            ->where('referrer_id', $user->id)
            ->latest()
            ->paginate(20);

        $totalCommission = TrainingCommission::where('referrer_id', $user->id)
            ->where('status', 'credited')
            ->sum('commission_amount');

        $totalCredited = TrainingCommission::where('referrer_id', $user->id)
            ->where('status', 'credited')
            ->count();

        $totalReversed = TrainingCommission::where('referrer_id', $user->id)
            ->where('status', 'reversed')
            ->count();

        return Inertia::render('Admin/TrainingCommissions/UserCommissions', [
            'user' => $user->only(['id', 'name', 'email', 'phone']),
            'commissions' => $commissions,
            'totalCommission' => (float) $totalCommission,
            'totalCredited' => $totalCredited,
            'totalReversed' => $totalReversed,
        ]);
    }

    /**
     * List ALL commissions (across all users) — optional overview page.
     * GET /admin/training-commissions
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $commissions = TrainingCommission::with([
            'buyer:id,name,email,phone',
            'referrer:id,name,email,phone',
        ])
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('referrer', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                })->orWhereHas('buyer', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $totalAll = TrainingCommission::where('status', 'credited')
            ->sum('commission_amount');

        return Inertia::render('Admin/TrainingCommissions/Index', [
            'commissions' => $commissions,
            'totalAll' => (float) $totalAll,
            'search' => $search,
        ]);
    }

    /**
     * Update commission amount (admin edit).
     * PATCH /admin/training-commissions/{commission}
     */
    public function update(Request $request, TrainingCommission $commission)
    {
        $data = $request->validate([
            'commission_amount' => 'required|numeric|min:0',
            'status' => 'nullable|in:credited,reversed',
        ]);

        DB::transaction(function () use ($commission, $data) {
            $commission->commission_amount = $data['commission_amount'];

            if (isset($data['status'])) {
                $commission->status = $data['status'];
            }

            $commission->save();
        });

        return response()->json([
            'success' => true,
            'message' => 'Commission updated successfully.',
            'commission' => $commission->fresh(),
        ]);
    }

    /**
     * Delete a commission (optional).
     */
    public function destroy(TrainingCommission $commission)
    {
        $commission->delete();

        return response()->json([
            'success' => true,
            'message' => 'Commission deleted.',
        ]);
    }
}