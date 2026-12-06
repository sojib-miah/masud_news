<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReporterOrder;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReporterOrderController extends Controller
{
    /* ==================== LIST ==================== */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', 'all');

        $orders = ReporterOrder::with(['user:id,name,phone', 'items'])
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q2) use ($search) {
                    $q2->where('order_number', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($u) use ($search) {
                            $u->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->withCount('items')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/ReporterOrders/Index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    /* ==================== DETAILS ==================== */
    public function show(ReporterOrder $reporterOrder)
    {
        $reporterOrder->load([
            'items.package.images',
            'shop',
            'user:id,name,phone,email',
        ]);

        return Inertia::render('Admin/ReporterOrders/Show', [
            'order' => $reporterOrder,
        ]);
    }

    /* ==================== UPDATE STATUS ==================== */
    public function updateStatus(Request $request, ReporterOrder $reporterOrder)
    {
        $request->validate([
            'status' => 'required|in:processing,delivered,canceled',
        ]);

        $oldStatus = $reporterOrder->status;
        $newStatus = $request->status;

        if ($oldStatus === $newStatus) {
            return back()->with('status', 'স্ট্যাটাস আগেই সেট করা ছিল।');
        }

        $reporterOrder->status = $newStatus;
        $reporterOrder->save();

        return back()->with(
            'status',
            'অর্ডার স্ট্যাটাস সফলভাবে "' . $this->statusLabel($newStatus) . '" এ আপডেট হয়েছে।'
        );
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'processing' => 'প্রসেসিং',
            'delivered' => 'ডেলিভার হয়েছে',
            'canceled' => 'বাতিল',
            default => $status,
        };
    }

    public function invoice(ReporterOrder $reporterOrder, InvoiceService $invoices)
    {
        return $invoices->stream($reporterOrder);
    }

    public function invoiceDownload(ReporterOrder $reporterOrder, InvoiceService $invoices)
    {
        return $invoices->download($reporterOrder);
    }
}
