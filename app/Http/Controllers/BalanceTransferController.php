<?php

namespace App\Http\Controllers;

use App\Models\BalanceTransfer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BalanceTransferController extends Controller
{
    /* ============================================================
     * Show transfer page
     * ============================================================ */
    public function index()
    {
        $user = Auth::user();

        $recent = BalanceTransfer::with(['sender:id,name,phone', 'receiver:id,name,phone'])
            ->where('sender_id', $user->id)
            ->orWhere('receiver_id', $user->id)
            ->latest()
            ->take(15)
            ->get();

        return Inertia::render('FrontEnd/Pathock/Transfer', [
            'balance' => (float) ($user->total_balance ?? 0),
            'recent' => $recent,
        ]);
    }

    /* ============================================================
     * Find a pathock by phone (AJAX)
     * ============================================================ */
    public function find(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $phone = trim($data['phone']);

        // Normalize phone: strip spaces/dashes
        $normalized = preg_replace('/\s+|-/', '', $phone);

        $user = User::where(function ($q) use ($phone, $normalized) {
            $q->where('phone', $phone)
                ->orWhere('phone', $normalized);
        })
            ->where('id', '!=', Auth::id())     // exclude self
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'এই নম্বরে কোনো পাঠক পাওয়া যায়নি।',
            ], 404);
        }

        // Must be a pathock
        $isPathock = strtolower(trim((string) $user->role)) === 'pathock'
            || $user->roles()->where('name', 'pathock')->exists();

        if (!$isPathock) {
            return response()->json([
                'success' => false,
                'message' => 'এই নম্বরের ইউজার একজন পাঠক (pathock) নন।',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
            ],
        ]);
    }

    /* ============================================================
     * Transfer balance — atomic
     * ============================================================ */
    public function transfer(Request $request)
    {
        $data = $request->validate([
            'receiver_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $sender = Auth::user();

        if ((int) $sender->id === (int) $data['receiver_id']) {
            return response()->json([
                'success' => false,
                'message' => 'নিজের নম্বরে টাকা পাঠানো যাবে না।',
            ], 422);
        }

        $receiver = User::findOrFail($data['receiver_id']);

        // Receiver must also be a pathock
        $isPathock = strtolower(trim((string) $receiver->role)) === 'pathock'
            || $receiver->roles()->where('name', 'pathock')->exists();

        if (!$isPathock) {
            return response()->json([
                'success' => false,
                'message' => 'শুধুমাত্র পাঠক (pathock) অ্যাকাউন্টে টাকা পাঠানো যাবে।',
            ], 422);
        }

        $amount = (float) $data['amount'];

        try {
            $result = DB::transaction(function () use ($sender, $receiver, $amount, $data) {
                // Refresh from DB to get latest balance
                $senderFresh = User::where('id', $sender->id)->lockForUpdate()->first();
                $receiverFresh = User::where('id', $receiver->id)->lockForUpdate()->first();

                $senderBalance = (float) ($senderFresh->total_balance ?? 0);

                if ($senderBalance < $amount) {
                    throw new \RuntimeException('পর্যাপ্ত ব্যালেন্স নেই।');
                }

                $receiverBalance = (float) ($receiverFresh->total_balance ?? 0);

                $senderNewBalance = $senderBalance - $amount;
                $receiverNewBalance = $receiverBalance + $amount;

                $senderFresh->total_balance = $senderNewBalance;
                $senderFresh->save();

                $receiverFresh->total_balance = $receiverNewBalance;
                $receiverFresh->save();

                $transfer = BalanceTransfer::create([
                    'sender_id' => $senderFresh->id,
                    'receiver_id' => $receiverFresh->id,
                    'amount' => $amount,
                    'sender_balance_before' => $senderBalance,
                    'sender_balance_after' => $senderNewBalance,
                    'receiver_balance_before' => $receiverBalance,
                    'receiver_balance_after' => $receiverNewBalance,
                    'note' => $data['note'] ?? null,
                ]);

                return $transfer;
            });

            return response()->json([
                'success' => true,
                'message' => 'সফলভাবে ' . $amount . ' টাকা পাঠানো হয়েছে।',
                'new_balance' => (float) Auth::user()->fresh()->total_balance,
                'transfer' => $result,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            logger()->error('Transfer failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'ট্রান্সফার ব্যর্থ হয়েছে। আবার চেষ্টা করুন।',
            ], 500);
        }
    }
}