<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label Pengiriman {{ $order->order_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #0f172a;
            background: #ffffff;
        }

        .page { padding: 20px; }

        /* ── Outer box ── */
        .label-box {
            border: 2.5px solid #0f172a;
            border-radius: 5px;
            overflow: hidden;
        }

        /* ── Header bar ── */
        .label-header {
            background: #0f172a;
            padding: 10px 14px;
        }

        /* ── AWB block ── */
        .awb-block {
            text-align: center;
            padding: 14px 12px 10px;
            border-bottom: 2px solid #0f172a;
            background: #fff;
        }
        .awb-caption {
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: #64748b;
            margin-bottom: 8px;
        }
        .awb-number {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 4px;
            color: #0f172a;
            border: 2.5px solid #0f172a;
            padding: 8px 20px;
            display: inline-block;
            border-radius: 4px;
        }
        .awb-empty {
            font-size: 11px;
            color: #94a3b8;
            font-style: italic;
            border: 2px dashed #cbd5e1;
            padding: 12px 20px;
            display: inline-block;
            border-radius: 4px;
        }

        /* ── Address sections ── */
        .addr-section {
            padding: 10px 14px;
            border-bottom: 1.5px solid #0f172a;
        }
        .addr-tag {
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .addr-name  { font-size: 14px; font-weight: 700; color: #0f172a; line-height: 1.2; }
        .addr-phone { font-size: 11.5px; color: #334155; margin-top: 2px; }
        .addr-text  { font-size: 10.5px; color: #475569; margin-top: 3px; line-height: 1.45; }

        /* ── Info row ── */
        .info-table { width: 100%; border-collapse: collapse; border-bottom: 1.5px solid #0f172a; }
        .info-cell  { padding: 8px 14px; vertical-align: top; }
        .info-key   { font-size: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #64748b; margin-bottom: 2px; }
        .info-val   { font-size: 12px; font-weight: 700; color: #0f172a; }

        /* ── Items ── */
        .items-block { padding: 8px 14px; border-bottom: 1px dashed #cbd5e1; }
        .items-title { font-size: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #64748b; margin-bottom: 6px; }
        .item-row    { font-size: 10px; color: #334155; padding: 3px 0; border-bottom: 1px dashed #f1f5f9; }

        /* ── Print footer ── */
        .print-footer { background: #f8fafc; padding: 5px 14px; font-size: 9px; color: #94a3b8; text-align: right; }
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
<div class="label-box">

    {{-- Header --}}
    <table class="label-header" style="width:100%; border-collapse:collapse;">
        <tr>
            <td style="color:#fff; font-size:16px; font-weight:700; letter-spacing:-0.3px; vertical-align:middle;">
                {{ $storeName }}
            </td>
            <td style="text-align:right; vertical-align:middle;">
                @if($order->courier)
                <span style="background:#fff; color:#0f172a; padding:4px 12px; border-radius:3px; font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:0.5px;">
                    {{ strtoupper($order->courier) }}@if($order->courier_service) &middot; {{ $order->courier_service }}@endif
                </span>
                @else
                <span style="color:#94a3b8; font-size:11px;">Kurir belum dipilih</span>
                @endif
            </td>
        </tr>
    </table>

    {{-- AWB --}}
    <div class="awb-block">
        <div class="awb-caption">Nomor Resi / AWB</div>
        @if($awb)
            <div class="awb-number">{{ $awb }}</div>
        @else
            <div class="awb-empty">Nomor resi belum tersedia</div>
        @endif
    </div>

    {{-- Pengirim --}}
    <div class="addr-section">
        <div class="addr-tag">Pengirim (From)</div>
        <div class="addr-name">{{ $storeName }}</div>
        <div class="addr-phone">{{ $storePhone }}</div>
        <div class="addr-text">{{ $storeAddress }}</div>
    </div>

    {{-- Penerima --}}
    <div class="addr-section">
        <div class="addr-tag">Penerima (To)</div>
        <div class="addr-name">{{ $order->receiver_name }}</div>
        <div class="addr-phone">{{ $order->receiver_phone }}</div>
        <div class="addr-text">{{ $order->shipping_address }}</div>
    </div>

    {{-- Info row --}}
    <table class="info-table">
        <tr>
            <td class="info-cell" style="width:33%; border-right:1px solid #e2e8f0;">
                <div class="info-key">No. Pesanan</div>
                <div class="info-val">{{ $order->order_number }}</div>
            </td>
            <td class="info-cell" style="width:34%; border-right:1px solid #e2e8f0;">
                <div class="info-key">Estimasi Tiba</div>
                <div class="info-val">{{ $order->estimated_days ?? '-' }}</div>
            </td>
            <td class="info-cell" style="width:33%;">
                <div class="info-key">Total Produk</div>
                <div class="info-val">{{ $order->items->count() }} item</div>
            </td>
        </tr>
    </table>

    {{-- Items --}}
    <div class="items-block">
        <div class="items-title">Isi Paket</div>
        @foreach($order->items as $item)
        <div class="item-row">
            <span>{{ $item->product_name }}</span>
            <span style="color:#94a3b8; font-size:9px; margin-left:4px;">{{ $item->sku_code }}</span>
            <span style="float:right; font-weight:700; color:#0f172a;">x{{ $item->quantity }}</span>
        </div>
        @endforeach
    </div>

    {{-- Print footer --}}
    <div class="print-footer">
        Dicetak: {{ now()->translatedFormat('d M Y, H:i') }} WIB &nbsp;&middot;&nbsp; {{ $storeName }}
    </div>

</div>
</div>
</body>
</html>
