<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use App\Models\ReporterCart;
use App\Models\ReporterOrder;
use App\Models\ReporterOrderItem;
use App\Models\Shop;
use App\Models\StockMoney;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ReporterOrderController extends Controller
{
    public function create()
    {
        $user = Auth::user();

        $carts = ReporterCart::with('package')
            ->where('user_id', $user->id)
            ->get();

        if ($carts->isEmpty()) {
            return redirect()
                ->route('reporter.cart.index')
                ->with('error', 'কার্ট খালি।');
        }

        $stockMoney = StockMoney::where('user_id', $user->id)
            ->where('status', 'approved')
            ->sum('amount');

        return Inertia::render('FrontEnd/Reporter/Checkout', [
            'carts' => $carts,
            'shops' => Shop::all(),
            'totalBalance' => (float) $user->reporter_income,
            'stockMoney' => (float) $stockMoney,
        ]);
    }

    /* ==================== PLACE ORDER ==================== */
    public function store(Request $request)
    {
        $request->validate([
            'delivery_type' => 'required|in:inside_dhaka,outside_dhaka,shop',
            'payment_method' => 'required|string',
            'email' => 'nullable|email',
            'shop_id' => 'nullable|required_if:delivery_type,shop|exists:shops,id',
            'use_balance' => 'nullable|boolean',
            'use_stock_money' => 'nullable|boolean',
        ]);

        $user = Auth::user();

        $carts = ReporterCart::with('package')
            ->where('user_id', $user->id)
            ->get();

        if ($carts->isEmpty()) {
            return back()->withErrors(['cart' => 'কার্ট খালি।']);
        }

        // subtotal
        $subtotal = $carts->sum(function ($cart) {
            $price = $cart->package->discount_price ?? $cart->package->price;
            return $price * $cart->quantity;
        });

        $delivery = $request->delivery_type === 'outside_dhaka' ? 100 : 0;
        $total = $subtotal + $delivery;
        $grandTotal = $total;

        $balanceUsed = 0;
        $stockMoneyUsed = 0;

        if ($request->use_balance) {
            $maxBalanceUse = $grandTotal * 0.20;
            $balanceUsed = min($user->reporter_income, $maxBalanceUse);
            $total -= $balanceUsed;
        }

        if ($request->use_stock_money) {
            $availableStock = StockMoney::where('user_id', $user->id)
                ->where('status', 'approved')
                ->sum('amount');
            $stockMoneyUsed = min($availableStock, $total);
            $total -= $stockMoneyUsed;
        }

        $order = DB::transaction(function () use ($user, $request, $carts, $subtotal, $delivery, $total, $balanceUsed, $stockMoneyUsed) {
            $order = ReporterOrder::create([
                'user_id' => $user->id,
                'order_number' => 'RPT-' . strtoupper(Str::random(8)),
                'name' => $user->name,
                'email' => $request->email,
                'phone' => $user->phone,
                'delivery_type' => $request->delivery_type,
                'shop_id' => $request->shop_id,
                'payment_method' => $request->payment_method,
                'subtotal' => $subtotal,
                'delivery_charge' => $delivery,
                'total' => $total,
                'balance_used' => $balanceUsed,
                'stock_money_used' => $stockMoneyUsed,
                'status' => 'processing',
            ]);

            // items
            foreach ($carts as $cart) {
                $price = $cart->package->discount_price ?? $cart->package->price;
                ReporterOrderItem::create([
                    'reporter_order_id' => $order->id,
                    'package_id' => $cart->package_id,
                    'package_name' => $cart->package->name,
                    'price' => $price,
                    'quantity' => $cart->quantity,
                    'line_total' => $price * $cart->quantity,
                ]);
            }

            // deduct balance
            if ($balanceUsed > 0) {
                $user->reporter_income -= $balanceUsed;
                $user->save();
            }

            // deduct stock money FIFO
            if ($stockMoneyUsed > 0) {
                $remaining = $stockMoneyUsed;
                $stocks = StockMoney::where('user_id', $user->id)
                    ->where('status', 'approved')
                    ->orderBy('id')
                    ->get();

                foreach ($stocks as $stock) {
                    if ($remaining <= 0)
                        break;
                    if ($stock->amount <= $remaining) {
                        $remaining -= $stock->amount;
                        $stock->amount = 0;
                    } else {
                        $stock->amount -= $remaining;
                        $remaining = 0;
                    }
                    $stock->save();
                }
            }

            // clear cart
            ReporterCart::where('user_id', $user->id)->delete();

            return $order;
        });

        return redirect()
            ->route('reporter.cart.index')
            ->with('status', 'অর্ডার সফলভাবে সম্পন্ন হয়েছে! অর্ডার #' . $order->order_number);
    }

    /* ==================== ORDER HISTORY ==================== */
    public function history(Request $request)
    {
        $userId = Auth::id();
        $status = $request->query('status', 'all');

        $orders = ReporterOrder::where('user_id', $userId)
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->withCount('items')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('FrontEnd/Reporter/OrderHistory', [
            'orders' => $orders,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    /* ==================== ORDER DETAILS ==================== */
    public function show(ReporterOrder $reporterOrder)
    {
        abort_if($reporterOrder->user_id !== Auth::id(), 403);

        $reporterOrder->load(['items.package.images', 'shop']);

        return Inertia::render('FrontEnd/Reporter/OrderDetails', [
            'order' => $reporterOrder,
        ]);
    }

    public function invoice(ReporterOrder $reporterOrder, InvoiceService $invoices)
    {
        abort_if($reporterOrder->user_id !== \Auth::id(), 403);
        return $invoices->stream($reporterOrder);
    }

    public function invoiceDownload(ReporterOrder $reporterOrder, InvoiceService $invoices)
    {
        abort_if($reporterOrder->user_id !== \Auth::id(), 403);
        return $invoices->download($reporterOrder);
    }
}
