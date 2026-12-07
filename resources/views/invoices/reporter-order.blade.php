<!DOCTYPE html>
<html lang="bn">

<head>
    <meta charset="UTF-8">
    <title>Invoice - {{ $order->order_number }}</title>
    <style>
        @font-face {
            font-family: 'Noto Sans Bengali';
            font-style: normal;
            font-weight: normal;
            src: url('{{ storage_path('fonts/NotoSansBengali-Regular.ttf') }}') format('truetype');
        }

        @font-face {
            font-family: 'Noto Sans Bengali';
            font-style: normal;
            font-weight: bold;
            src: url('{{ storage_path('fonts/NotoSansBengali-Bold.ttf') }}') format('truetype');
        }

        @page {
            margin: 20px 25px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'notosansbengali', sans-serif;
            /* mPDF এখানে ফন্টটি খুঁজে নেবে */
            font-size: 12px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        .wrap {
            max-width: 780px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 16px;
            border-bottom: 3px solid #16a34a;
            margin-bottom: 20px;
        }

        .brand-name {
            font-size: 26px;
            font-weight: bold;
            color: #166534;
            letter-spacing: 1px;
        }

        .brand-sub {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
        }

        .invoice-title {
            font-size: 22px;
            font-weight: bold;
            color: #0f172a;
            text-align: right;
            letter-spacing: 2px;
        }

        .invoice-meta {
            font-size: 11px;
            color: #475569;
            text-align: right;
            margin-top: 4px;
        }

        /* Two-col info */
        .info-grid {
            display: flex;
            justify-content: space-between;
            margin-bottom: 22px;
            gap: 20px;
        }

        .info-box {
            flex: 1;
        }

        .info-box h4 {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: #475569;
            margin: 0 0 6px;
            letter-spacing: 1px;
        }

        .info-box p {
            margin: 2px 0;
            font-size: 12px;
            color: #0f172a;
        }

        .info-box .muted {
            color: #64748b;
        }

        /* Status badge */
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-green {
            background: #dcfce7;
            color: #166534;
        }

        .badge-amber {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-red {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-slate {
            background: #e2e8f0;
            color: #334155;
        }

        /* Items table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
        }

        thead th {
            background: #16a34a;
            color: #fff;
            padding: 10px 12px;
            font-size: 11px;
            font-weight: bold;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        thead th:first-child {
            border-top-left-radius: 6px;
        }

        thead th:last-child {
            border-top-right-radius: 6px;
            text-align: right;
        }

        thead th.text-right {
            text-align: right;
        }

        thead th.text-center {
            text-align: center;
        }

        tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
            vertical-align: top;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        td.text-right {
            text-align: right;
        }

        td.text-center {
            text-align: center;
        }

        .item-name {
            font-weight: bold;
            color: #0f172a;
        }

        .item-sub {
            font-size: 10px;
            color: #64748b;
            margin-top: 2px;
        }

        /* Summary */
        .summary-wrap {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }

        .summary {
            width: 320px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 12px;
            color: #475569;
        }

        .summary-row span:last-child {
            font-weight: bold;
            color: #0f172a;
        }

        .summary-row.discount span:last-child {
            color: #16a34a;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            padding: 12px 14px;
            margin-top: 8px;
            background: #16a34a;
            color: #fff;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
        }

        /* Notes */
        .notes {
            background: #f1f5f9;
            padding: 12px 16px;
            border-left: 4px solid #16a34a;
            border-radius: 4px;
            font-size: 11px;
            color: #475569;
            margin-bottom: 20px;
        }

        .notes strong {
            color: #0f172a;
        }

        /* Footer */
        .footer {
            text-align: center;
            font-size: 10px;
            color: #94a3b8;
            padding-top: 16px;
            border-top: 1px dashed #cbd5e1;
        }

        .footer strong {
            color: #16a34a;
        }
    </style>
</head>

<body>
    <div class="wrap">

        <!-- HEADER -->
        <div class="header">
            <div>
                <div class="brand-name">BangladeshNews Today</div>
                <div class="brand-sub">Reporter Package Order Invoice</div>
            </div>
            <div>
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-meta">
                    #{{ $order->order_number }}<br>
                    {{ $generatedAt->format('d M Y, h:i A') }}
                </div>
            </div>
        </div>

        <!-- INFO GRID -->
        <div class="info-grid">
            <div class="info-box">
                <h4>Billed To</h4>
                <p><strong>{{ $order->name ?: $order->user->name ?? '—' }}</strong></p>
                <p class="muted">{{ $order->phone ?: $order->user->phone ?? '—' }}</p>
                <p class="muted">{{ $order->email ?: $order->user->email ?? '—' }}</p>
            </div>

            <div class="info-box">
                <h4>Delivery</h4>
                <p>{{ $deliveryMap[$order->delivery_type] ?? $order->delivery_type }}</p>
                @if ($order->shop)
                    <p class="muted">Pickup: {{ $order->shop->name }} — {{ $order->shop->location }}</p>
                @endif
                <p class="muted">Payment: {{ ucfirst($order->payment_method) }}</p>
            </div>

            <div class="info-box" style="text-align: right;">
                <h4>Status</h4>
                <span
                    class="badge
                @if ($order->status === 'delivered') badge-green
                @elseif($order->status === 'processing') badge-amber
                @elseif($order->status === 'canceled') badge-red
                @else badge-slate @endif">
                    {{ $statusLabel }}
                </span>
            </div>
        </div>

        <!-- ITEMS -->
        <table>
            <thead>
                <tr>
                    <th>Package</th>
                    <th class="text-center">Qty</th>
                    <th class="text-right">Unit Price</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>
                            <div class="item-name">{{ $item->package_name }}</div>
                            @if ($item->package)
                                <div class="item-sub">{{ $item->package->description ?? '' }}</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-right">৳{{ number_format($item->price, 0) }}</td>
                        <td class="text-right"><strong>৳{{ number_format($item->line_total, 0) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- SUMMARY -->
        <div class="summary-wrap">
            <div class="summary">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>৳{{ number_format($order->subtotal, 0) }}</span>
                </div>
                <div class="summary-row">
                    <span>Delivery Charge</span>
                    <span>৳{{ number_format($order->delivery_charge, 0) }}</span>
                </div>

                @if ($order->balance_used > 0)
                    <div class="summary-row discount">
                        <span>Balance Used</span>
                        <span>− ৳{{ number_format($order->balance_used, 0) }}</span>
                    </div>
                @endif

                @if ($order->stock_money_used > 0)
                    <div class="summary-row discount">
                        <span>Stock Money Used</span>
                        <span>− ৳{{ number_format($order->stock_money_used, 0) }}</span>
                    </div>
                @endif

                <div class="summary-total">
                    <span>Total Payable</span>
                    <span>৳{{ number_format($order->total, 0) }}</span>
                </div>
            </div>
        </div>

        <!-- NOTES -->
        <div class="notes">
            <strong>Note:</strong>
            এই ইনভয়েসটি একটি কম্পিউটার-জেনারেটেড ডকুমেন্ট। কোনো স্বাক্ষরের প্রয়োজন নেই।
            কোনো প্রশ্ন থাকলে যোগাযোগ করুন: <strong>01320991356</strong>
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <strong>BangladeshNews Today</strong> — Reporter Package Portal · Generated on
            {{ $generatedAt->format('d M Y') }}
        </div>
    </div>
</body>

</html>
