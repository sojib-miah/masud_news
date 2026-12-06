<?php

namespace App\Services;

use App\Models\ReporterOrder;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceService
{
    /**
     * Build the invoice view data.
     */
    public function data(ReporterOrder $order): array
    {
        $order->load(['items.package.images', 'shop', 'user:id,name,phone,email']);

        return [
            'order' => $order,
            'generatedAt' => now(),
            'statusLabel' => $this->statusLabel($order->status),
            'deliveryMap' => [
                'inside_dhaka' => 'ঢাকার ভিতরে',
                'outside_dhaka' => 'ঢাকার বাইরে',
                'shop' => 'দোকান থেকে সংগ্রহ',
            ],
        ];
    }

    /**
     * Stream the invoice as a downloadable PDF.
     */
    public function download(ReporterOrder $order)
    {
        $pdf = Pdf::loadView('invoices.reporter-order', $this->data($order))
            ->setPaper('a4')
            ->setOption([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'defaultFont' => 'DejaVu Sans',   // supports Bangla better than Helvetica
            ]);

        return $pdf->download('invoice-' . $order->order_number . '.pdf');
    }

    /**
     * Stream the invoice for inline display (browser PDF viewer).
     */
    public function stream(ReporterOrder $order)
    {
        $pdf = Pdf::loadView('invoices.reporter-order', $this->data($order))
            ->setPaper('a4')
            ->setOption([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
            ]);

        return $pdf->stream('invoice-' . $order->order_number . '.pdf');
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
}