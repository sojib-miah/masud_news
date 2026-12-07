<!DOCTYPE html>
<html lang="bn">

<head>
    <meta charset="UTF-8">
    <title>Invoice #{{ $order->id }}</title>
    <style>
        @page {
            margin: 15mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 13px;
            color: #333;
        }

        .header {
            border-bottom: 3px solid #059669;
            padding-bottom: 15px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
        }

        .title {
            font-size: 24px;
            font-weight: bold;
            color: #059669;
        }

        .info-table {
            width: 100%;
            margin-bottom: 30px;
        }

        .info-table td {
            vertical-align: top;
            padding-bottom: 10px;
        }

        .label {
            font-size: 11px;
            color: #666;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .items-table th {
            background-color: #f3f4f6;
            text-align: left;
            padding: 10px;
            font-size: 12px;
            color: #4b5563;
        }

        .items-table td {
            border-bottom: 1px solid #e5e7eb;
            padding: 12px 10px;
        }

        .items-table .text-right {
            text-align: right;
        }

        .items-table .text-center {
            text-align: center;
        }

        .summary {
            width: 250px;
            float: right;
            margin-bottom: 30px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            font-weight: bold;
            font-size: 16px;
            color: #059669;
        }

        .footer {
            clear: both;
            text-align: center;
            font-size: 11px;
            color: #9ca3af;
            margin-top: 50px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
    </style>
</head>

<body>
    <div class="header">
        <div>
            <div class="title">BANGLADESH NEWS TODAY</div>
            <div style="font-size: 12px; color: #666; margin-top: 5px;">Pathock Product Invoice</div>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 20px; font-weight: bold; color: #333;">INVOICE</div>
            <div style="font-size: 12px; color: #666; margin-top: 5px;">#{{ $order->id }}</div>
            <div style="font-size: 12px; color: #666;">{{ \Carbon\Carbon::parse($order->created_at)->format('d M Y') }}
            </div>
        </div>
    </div>

    <table class="info-table">
        <tr>
            <td width="50%">
                <div class="label">Billed To</div>
                <div style="font-weight: bold; font-size: 15px;">{{ $order->name ?? 'Guest' }}</div>
                <div style="margin-top: 4px;">Phone: {{ $order->phone ?? '—' }}</div>
                <div>Email: {{ $order->email ?? '—' }}</div>
            </td>
            <td width="50%" style="text-align: right;">
                <div class="label">Delivery Info</div>
                <div style="font-weight: bold; font-size: 14px;">
                    {{ ucwords(str_replace('_', ' ', $order->delivery_type)) }}</div>
                @if ($order->shop)
                    <div style="margin-top: 4px;">Shop: {{ $order->shop->name }}</div>
                @endif
                <div>Payment: {{ strtoupper($order->payment_method) }}</div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Product</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Price</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td style="font-weight: bold;">{{ $item->product->name ?? 'Product' }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">৳{{ number_format($item->price, 0) }}</td>
                    <td class="text-right" style="font-weight: bold;">
                        ৳{{ number_format($item->price * $item->quantity, 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary">
        <div class="summary-row">
            <span>Subtotal</span>
            <span>৳{{ number_format($order->subtotal, 0) }}</span>
        </div>
        <div class="summary-row">
            <span>Delivery</span>
            <span>৳{{ number_format($order->delivery_charge, 0) }}</span>
        </div>
        <div class="summary-total">
            <span>Total</span>
            <span>৳{{ number_format($order->total, 0) }}</span>
        </div>
    </div>

    <div class="footer">
        This is a computer-generated invoice. No signature required.<br>
        Thank you for shopping with Bangladesh News Today!
    </div>
</body>

</html>
