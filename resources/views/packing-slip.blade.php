<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Packing Slip {{ $order->order_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #1e293b;
            background: #ffffff;
            line-height: 1.4;
        }

        .page { padding: 32px 40px; }

        /* ── Header ── */
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .store-name   { font-size: 20px; font-weight: 700; color: #1e293b; letter-spacing: -0.3px; }
        .store-sub    { font-size: 10px; color: #64748b; margin-top: 3px; line-height: 1.5; }
        .doc-title    { font-size: 24px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 3px; text-align: right; }
        .doc-number   { font-size: 13px; font-weight: 600; color: #475569; text-align: right; margin-top: 4px; }
        .doc-date     { font-size: 10px; color: #94a3b8; text-align: right; margin-top: 2px; }

        .divider-dark { border: none; border-top: 2px solid #0f172a; margin: 12px 0 18px; }
        .divider      { border: none; border-top: 1px solid #e2e8f0; margin: 14px 0; }

        /* ── Info grid ── */
        .info-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin-bottom: 20px; }
        .info-cell  { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 5px; padding: 10px 12px; vertical-align: top; width: 50%; }
        .cell-label { font-size: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; margin-bottom: 5px; }
        .cell-name  { font-size: 13px; font-weight: 700; color: #0f172a; }
        .cell-line  { font-size: 11px; color: #475569; margin-top: 1px; }

        /* ── AWB badge ── */
        .awb-box {
            background: #0f172a;
            color: #fff;
            border-radius: 5px;
            padding: 10px 16px;
            margin-bottom: 20px;
            display: table;
            width: 100%;
        }
        .awb-key { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: #94a3b8; }
        .awb-val { font-family: 'DejaVu Sans Mono', monospace; font-size: 20px; font-weight: 700; letter-spacing: 3px; color: #fff; margin-top: 3px; }
        .awb-none { font-size: 11px; color: #64748b; margin-top: 3px; font-style: italic; }

        /* ── Items table ── */
        .section-label { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; margin-bottom: 8px; }
        .prod-table { width: 100%; border-collapse: collapse; }
        .prod-table thead tr { background: #1e293b; }
        .prod-table thead th {
            padding: 8px 10px;
            font-size: 9px;
            font-weight: 700;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .prod-table thead th.c { text-align: center; }
        .prod-table tbody td {
            padding: 9px 10px;
            font-size: 11.5px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .prod-table tbody tr:last-child td { border-bottom: none; }
        .prod-table tbody tr:nth-child(even) td { background: #f8fafc; }
        .prod-table td.c { text-align: center; }
        .prod-table td.r { text-align: right; }
        .sku { font-size: 9px; color: #94a3b8; margin-top: 2px; }
        .check-box { width: 16px; height: 16px; border: 1.5px solid #94a3b8; border-radius: 2px; display: inline-block; }

        /* ── Notes ── */
        .notes-box { background: #fffbeb; border-left: 3px solid #f59e0b; padding: 8px 12px; margin-bottom: 18px; font-size: 11px; color: #78350f; }

        /* ── Footer ── */
        .footer { margin-top: 28px; border-top: 1px solid #e2e8f0; padding-top: 12px; font-size: 10px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
@php
    $storeName    = \App\Models\StoreSetting::get('store_name', 'Toko');
    $storeAddress = \App\Models\StoreSetting::get('store_address', '-');
    $storePhone   = \App\Models\StoreSetting::get('store_phone', '-');
    $awb          = $order->shipper_awb ?? $order->tracking_number;
@endphp

<div class="page">

    {{-- Header --}}
    <table class="header-table">
        <tr>
            <td style="vertical-align:top; width:55%;">
                <div class="store-name">{{ $storeName }}</div>
                <div class="store-sub">
                    {{ $storeAddress }}<br>
                    {{ $storePhone }}
                </div>
            </td>
            <td style="vertical-align:top;">
                <div class="doc-title">Packing Slip</div>
                <div class="doc-number">#{{ $order->order_number }}</div>
                <div class="doc-date">Tanggal: {{ $order->created_at->translatedFormat('d F Y') }}</div>
                @if($order->paid_at)
                <div class="doc-date">Dibayar: {{ $order->paid_at->translatedFormat('d F Y') }}</div>
                @endif
            </td>
        </tr>
    </table>

    <hr class="divider-dark">

    {{-- AWB --}}
    <div class="awb-box">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="vertical-align:top;">
                    <div class="awb-key">Nomor Resi / AWB</div>
                    @if($awb)
                        <div class="awb-val">{{ $awb }}</div>
                    @else
                        <div class="awb-none">Belum tersedia</div>
                    @endif
                </td>
                <td style="text-align:right; vertical-align:top;">
                    @if($order->courier)
                    <span style="background:#fff; color:#0f172a; padding:4px 12px; border-radius:3px; font-size:12px; font-weight:800; text-transform:uppercase; display:inline-block; margin-top:6px;">
                        {{ strtoupper($order->courier) }}
                        @if($order->courier_service) &middot; {{ $order->courier_service }}@endif
                    </span>
                    @if($order->estimated_days)
                        <div style="font-size:10px; color:#64748b; margin-top:4px;">Estimasi: {{ $order->estimated_days }}</div>
                    @endif
                    @endif
                </td>
            </tr>
        </table>
    </div>

    {{-- Customer & Address --}}
    <table class="info-table">
        <tr>
            <td class="info-cell">
                <div class="cell-label">Penerima</div>
                <div class="cell-name">{{ $order->receiver_name }}</div>
                <div class="cell-line">{{ $order->receiver_phone }}</div>
                @if($order->user)<div class="cell-line" style="color:#94a3b8; font-size:10px;">{{ $order->user->email }}</div>@endif
            </td>
            <td class="info-cell">
                <div class="cell-label">Alamat Pengiriman</div>
                <div class="cell-name">{{ $order->receiver_name }}</div>
                <div class="cell-line">{{ $order->shipping_address }}</div>
            </td>
        </tr>
    </table>

    {{-- Notes --}}
    @if($order->notes)
    <div class="notes-box"><strong>Catatan dari Pembeli:</strong> {{ $order->notes }}</div>
    @endif

    {{-- Items --}}
    <div class="section-label">Daftar Item ({{ $order->items->count() }} produk)</div>
    <table class="prod-table">
        <thead>
            <tr>
                <th style="width:28px;" class="c">No</th>
                <th>Nama Produk</th>
                <th style="width:100px;" class="c">SKU</th>
                <th style="width:60px;" class="c">Qty</th>
                <th style="width:50px;" class="c">Cek</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $i => $item)
            <tr>
                <td class="c" style="color:#94a3b8; font-size:10px;">{{ $i + 1 }}</td>
                <td>
                    {{ $item->product_name }}
                    <div class="sku">{{ $item->sku_code }}</div>
                </td>
                <td class="c" style="font-family:'DejaVu Sans Mono',monospace; font-size:10px; color:#475569;">{{ $item->sku_code }}</td>
                <td class="c" style="font-weight:700; font-size:13px;">{{ $item->quantity }}</td>
                <td class="c"><span class="check-box"></span></td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Footer --}}
    <div class="footer">
        {{ $storeName }} &middot; {{ $storeAddress }} &middot; {{ $storePhone }}<br>
        Dokumen ini dicetak otomatis oleh sistem pada {{ now()->translatedFormat('d F Y, H:i') }} WIB
    </div>

</div>
</body>
</html>
