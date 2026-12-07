<?php

namespace App\Services;

use App\Models\ReporterOrder;
use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;

class InvoiceService
{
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

    public function download(ReporterOrder $order)
    {
        $mpdf = $this->makeMpdf();
        $mpdf->WriteHTML(view('invoices.reporter-order', $this->data($order))->render());
        return $mpdf->Output('invoice-' . $order->order_number . '.pdf', 'D'); // D = Download
    }

    public function stream(ReporterOrder $order)
    {
        $mpdf = $this->makeMpdf();
        $mpdf->WriteHTML(view('invoices.reporter-order', $this->data($order))->render());
        return $mpdf->Output('invoice-' . $order->order_number . '.pdf', 'I'); // I = Inline (Browser)
    }

    private function makeMpdf(): Mpdf
    {
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        // mPDF কনফিগারেশন
        return new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'fontDir' => array_merge($fontDirs, [
                storage_path('fonts'), // আপনার কাস্টম ফন্টের ডিরেক্টরি
            ]),
            'fontdata' => $fontData + [
                'notosansbengali' => [
                    'R' => 'NotoSansBengali-Regular.ttf',
                    'B' => 'NotoSansBengali-Bold.ttf',
                ],
            ],
            'default_font' => 'notosansbengali',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
        ]);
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