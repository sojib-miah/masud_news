<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use App\Models\ReporterCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReporterCartController extends Controller
{
    public function add(Request $request)
    {
        $request->validate([
            'package_id' => 'required|integer|exists:packages,id',
            'quantity' => 'nullable|integer|min:1|max:99',
        ]);

        $userId = Auth::id();
        $packageId = $request->package_id;
        $qty = (int) ($request->quantity ?? 1);

        $cart = ReporterCart::firstOrNew([
            'user_id' => $userId,
            'package_id' => $packageId,
        ]);
        $cart->quantity = $cart->exists ? $cart->quantity + $qty : $qty;
        $cart->save();

        return response()->json([
            'success' => true,
            'message' => 'প্যাকেজ কার্টে যোগ হয়েছে।',
            'cart_count' => ReporterCart::where('user_id', $userId)->sum('quantity'),
        ]);
    }

    /* ==================== CART COUNT (for header badge) ==================== */
    public function count()
    {
        $count = ReporterCart::where('user_id', Auth::id())->sum('quantity');
        return response()->json(['count' => (int) $count]);
    }

    /* ==================== CART PAGE ==================== */
    public function index()
    {
        $carts = ReporterCart::with('package.images')
            ->where('user_id', Auth::id())
            ->get();

        return \Inertia\Inertia::render('FrontEnd/Reporter/Cart', [
            'carts' => $carts,
        ]);
    }

    /* ==================== UPDATE QUANTITY ==================== */
    public function update(Request $request, ReporterCart $cart)
    {
        abort_if($cart->user_id !== Auth::id(), 403);

        $request->validate([
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        $cart->update(['quantity' => $request->quantity]);

        return response()->json(['success' => true]);
    }

    /* ==================== REMOVE ITEM ==================== */
    public function remove(ReporterCart $cart)
    {
        abort_if($cart->user_id !== Auth::id(), 403);

        $cart->delete();

        return response()->json([
            'success' => true,
            'cart_count' => ReporterCart::where('user_id', Auth::id())->sum('quantity'),
        ]);
    }
}
