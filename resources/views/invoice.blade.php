<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #1e293b;
            background: #ffffff;
            line-height: 1.4;
        }

        /* ── Page ── */
        .page {
            padding: 36px 44px;
        }

        /* ── Divider ── */
        .divider {
            border: none;
            border-top: 1px solid #e2e8f0;
            margin: 18px 0;
        }
        .divider-blue {
            border: none;
            border-top: 2.5px solid #2563eb;
            margin: 0 0 24px 0;
        }

        /* ── Section label ── */
        .section-label {
            font-size: 9px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }

        /* ── Header area ── */
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .brand-name {
            font-size: 22px;
            font-weight: 700;
            color: #2563eb;
            letter-spacing: -0.3px;
            line-height: 1.1;
        }
        .brand-sub { font-size: 10.5px; color: #64748b; margin-top: 3px; line-height: 1.5; }

        .invoice-word {
            font-size: 28px;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 4px;
            line-height: 1;
            text-align: right;
        }
        .invoice-num { font-size: 13px; font-weight: 600; color: #2563eb; text-align: right; margin-top: 5px; }
        .invoice-date { font-size: 10.5px; color: #64748b; text-align: right; margin-top: 2px; }

        /* ── Status stamp ── */
        .stamp {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .stamp-lunas    { background: #dcfce7; color: #15803d; border: 1.5px solid #86efac; }
        .stamp-pending  { background: #fef3c7; color: #92400e; border: 1.5px solid #fbbf24; }
        .stamp-batal    { background: #fee2e2; color: #b91c1c; border: 1.5px solid #fca5a5; }

        /* ── Info grid (3 cols) ── */
        .info-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin-bottom: 20px; }
        .info-cell {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px 14px;
            vertical-align: top;
            width: 33.33%;
        }
        .info-cell p { font-size: 11px; color: #475569; line-height: 1.55; margin: 0; }
        .info-cell .val { font-size: 12px; font-weight: 600; color: #0f172a; }
        .info-cell .mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 12px; color: #2563eb; letter-spacing: 1px; }

        /* ── Product table ── */
        .prod-table { width: 100%; border-collapse: collapse; }
        .prod-table thead tr { background: #1e293b; }
        .prod-table thead th {
            padding: 9px 12px;
            font-size: 10px;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .prod-table thead th.c { text-align: center; }
        .prod-table thead th.r { text-align: right; }
        .prod-table tbody td {
            padding: 9px 12px;
            font-size: 11.5px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .prod-table tbody tr:nth-child(even) td { background: #f8fafc; }
        .prod-table tbody td.c { text-align: center; }
        .prod-table tbody td.r { text-align: right; }
        .prod-table td.num { color: #94a3b8; text-align: center; font-size: 11px; }
        .sku { font-size: 10px; color: #94a3b8; margin-top: 2px; }

        /* ── Summary ── */
        .summary-outer { width: 100%; border-collapse: collapse; }
        .summary-outer td.left-space { width: 55%; }
        .summary-inner { width: 100%; border-collapse: collapse; }
        .summary-inner td { padding: 5px 0; font-size: 12px; }
        .summary-inner .lbl { color: #64748b; }
        .summary-inner .amt { text-align: right; color: #1e293b; }
        .summary-inner .green { color: #16a34a; }
        .summary-inner .total-row td {
            padding: 10px 0 4px;
            border-top: 2px solid #2563eb;
            font-size: 15px;
            font-weight: 700;
        }
        .summary-inner .total-row .lbl { color: #1e40af; }
        .summary-inner .total-row .amt { color: #2563eb; }

        /* ── Bank info ── */
        .bank-table { width: 100%; border-collapse: collapse; border: 1px solid #bfdbfe; border-radius: 6px; }
        .bank-table td { padding: 8px 14px; font-size: 11.5px; border-bottom: 1px solid #dbeafe; }
        .bank-table tr:last-child td { border-bottom: none; }

        /* ── Footer ── */
        .footer-table { width: 100%; border-collapse: collapse; }
        .footer-table td { vertical-align: bottom; }
        .footer-left { font-size: 10px; color: #94a3b8; line-height: 1.7; }
        .footer-left strong { color: #64748b; }

        /* ── Big stamp (right side of footer) ── */
        .big-stamp {
            padding: 8px 20px;
            border-radius: 6px;
            font-size: 22px;
            font-weight: 900;
            letter-spacing: 5px;
            text-align: center;
            display: inline-block;
        }
        .big-lunas  { border: 3px solid #16a34a; color: #16a34a; background: #f0fdf4; }
        .big-batal  { border: 3px solid #dc2626; color: #dc2626; background: #fef2f2; }
        .big-belum  { border: 3px dashed #f59e0b; color: #b45309; background: #fffbeb; }

        /* ── Note box ── */
        .note { background: #fffbeb; border-left: 3px solid #f59e0b; padding: 8px 12px; margin-bottom: 18px; font-size: 11px; color: #78350f; }

        /* ── Page break safety ── */
        .no-break { page-break-inside: avoid; }
    </style>
</head>
<body>
@php
    $storeName    = \App\Models\StoreSetting::get('store_name', 'Jaya PC Jakarta');
    $storeAddress = \App\Models\StoreSetting::get('store_address', 'Jakarta, Indonesia');
    $storePhone   = \App\Models\StoreSetting::get('store_phone', '-');
    $storeEmail   = \App\Models\StoreSetting::get('store_email', '-');
    $bankAccounts = json_decode(\App\Models\StoreSetting::get('bank_accounts', '[]'), true) ?? [];

    $isLunas   = in_array($order->status, ['paid','processing','shipping','completed']);
    $isBatal   = $order->status === 'cancelled';
    $isPending = !$isLunas && !$isBatal;

    $stampClass = $isLunas ? 'stamp-lunas' : ($isBatal ? 'stamp-batal' : 'stamp-pending');
    $stampText  = $isLunas ? 'Lunas' : ($isBatal ? 'Dibatalkan' : 'Belum Lunas');

    $taxEnabled = (bool) \App\Models\StoreSetting::get('tax_enabled', '0');
    $taxPct     = (float) \App\Models\StoreSetting::get('tax_percentage', '11');
    $taxAmount  = $taxEnabled ? round($order->total_product_price * $taxPct / 100) : 0;
@endphp

<div class="page">

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- HEADER                                              --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <table class="header-table">
        <tr>
            <td style="vertical-align:top; width:55%;">
                <div class="brand-name">{{ $storeName }}</div>
                <div class="brand-sub">
                    {{ $storeAddress }}<br>
                    Tel: {{ $storePhone }}<br>
                    {{ $storeEmail }}
                </div>
            </td>
            <td style="vertical-align:top; text-align:right;">
                <div class="invoice-word">Invoice</div>
                <div class="invoice-num">#{{ $order->order_number }}</div>
                <div class="invoice-date">Tanggal: {{ $order->created_at->translatedFormat('d F Y') }}</div>
                @if($order->paid_at)
                <div class="invoice-date">Dibayar: {{ $order->paid_at->translatedFormat('d F Y') }}</div>
                @endif
                <div style="margin-top:7px; text-align:right;">
                    <span class="stamp {{ $stampClass }}">{{ $stampText }}</span>
                </div>
            </td>
        </tr>
    </table>

    <hr class="divider-blue">

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- INFO: PELANGGAN · ALAMAT · PEMBAYARAN               --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <table class="info-table no-break">
        <tr>
            {{-- Pelanggan --}}
            <td class="info-cell">
                <div class="section-label">Pelanggan</div>
                @if($order->user)
                    <p class="val">{{ $order->user->name }}</p>
                    <p>{{ $order->user->email }}</p>
                @else
                    <p class="val">{{ $order->receiver_name }}</p>
                    @if($order->guest_email)<p>{{ $order->guest_email }}</p>@endif
                @endif
                @if($order->receiver_phone)<p>{{ $order->receiver_phone }}</p>@endif
            </td>

            {{-- Alamat Pengiriman --}}
            <td class="info-cell">
                <div class="section-label">Alamat Pengiriman</div>
                <p class="val">{{ $order->receiver_name }}</p>
                <p>{{ $order->shipping_address }}</p>
                @if($order->receiver_phone)<p>{{ $order->receiver_phone }}</p>@endif
            </td>

            {{-- Pembayaran & Kurir --}}
            <td class="info-cell">
                <div class="section-label">Pembayaran &amp; Pengiriman</div>
                <p class="val">{{ $order->payment_method }}</p>
                @if($order->courier)
                    <p style="margin-top:6px;" class="val">{{ $order->courier }} — {{ $order->courier_service }}</p>
                    @if($order->estimated_days)<p>Estimasi: {{ $order->estimated_days }}</p>@endif
                @endif
                @if($order->tracking_number)
                    <p style="margin-top:5px; font-size:9px; color:#94a3b8; text-transform:uppercase; letter-spacing:.5px;">No. Resi</p>
                    <p class="mono">{{ $order->tracking_number }}</p>
                @endif
            </td>
        </tr>
    </table>

    {{-- Catatan --}}
    @if($order->notes)
    <div class="note no-break"><strong>Catatan:</strong> {{ $order->notes }}</div>
    @endif

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- TABEL PRODUK                                        --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <div class="section-label" style="margin-bottom:8px;">Daftar Produk</div>
    <table class="prod-table">
        <thead>
            <tr>
                <th style="width:32px;" class="c">No</th>
                <th>Nama Produk</th>
                <th style="width:70px;" class="c">Qty</th>
                <th style="width:115px;" class="r">Harga Satuan</th>
                <th style="width:125px;" class="r">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $i => $item)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td>
                    {{ $item->product_name }}
                    <div class="sku">SKU: {{ $item->sku_code }}</div>
                </td>
                <td class="c">{{ $item->quantity }}</td>
                <td class="r">Rp {{ number_format($item->price_at_purchase, 0, ',', '.') }}</td>
                <td class="r">Rp {{ number_format($item->price_at_purchase * $item->quantity, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- RINGKASAN HARGA                                     --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <div class="no-break" style="margin-top:4px;">
        <table class="summary-outer">
            <tr>
                <td class="left-space"></td>
                <td style="padding-top:8px;">
                    <table class="summary-inner">
                        <tr>
                            <td class="lbl">Subtotal Produk</td>
                            <td class="amt">Rp {{ number_format($order->total_product_price, 0, ',', '.') }}</td>
                        </tr>
                        @if($order->voucher_discount > 0)
                        <tr>
                            <td class="lbl green">Diskon ({{ $order->voucher_code }})</td>
                            <td class="amt green">&#8722;Rp {{ number_format($order->voucher_discount, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td class="lbl">
                                Ongkos Kirim
                                @if($order->shipping_voucher_code && $order->shipping_cost == 0)
                                    <span style="font-size:9px; color:#16a34a;"> (Gratis)</span>
                                @endif
                            </td>
                            <td class="amt {{ $order->shipping_cost == 0 ? 'green' : '' }}">
                                {{ $order->shipping_cost > 0 ? 'Rp ' . number_format($order->shipping_cost, 0, ',', '.') : 'GRATIS' }}
                            </td>
                        </tr>
                        @if($taxEnabled && $taxAmount > 0)
                        <tr>
                            <td class="lbl">PPN ({{ $taxPct }}%)</td>
                            <td class="amt">Rp {{ number_format($taxAmount, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        <tr class="total-row">
                            <td class="lbl">Total Pembayaran</td>
                            <td class="amt">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- INFO REKENING (hanya pending)                       --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    @if($isPending && count($bankAccounts) > 0)
    <div class="no-break" style="margin-top:22px;">
        <div class="section-label" style="margin-bottom:8px;">Informasi Pembayaran</div>
        <table style="width:100%; border-collapse:collapse; border:1px solid #bfdbfe; background:#eff6ff;">
            <thead>
                <tr style="background:#dbeafe;">
                    <th style="padding:7px 12px; text-align:left; font-size:10px; font-weight:700; color:#1e40af; width:25%;">Bank</th>
                    <th style="padding:7px 12px; text-align:left; font-size:10px; font-weight:700; color:#1e40af; width:35%;">No. Rekening</th>
                    <th style="padding:7px 12px; text-align:left; font-size:10px; font-weight:700; color:#1e40af;">Atas Nama</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bankAccounts as $bank)
                <tr style="{{ !$loop->last ? 'border-bottom:1px solid #dbeafe;' : '' }}">
                    <td style="padding:8px 12px; font-size:12px; font-weight:700; color:#0f172a;">{{ $bank['bank'] }}</td>
                    <td style="padding:8px 12px; font-size:13px; font-weight:800; color:#2563eb; font-family:'DejaVu Sans Mono',monospace; letter-spacing:1px;">{{ $bank['account_number'] }}</td>
                    <td style="padding:8px 12px; font-size:11.5px; color:#334155;">{{ $bank['account_name'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <p style="font-size:10px; color:#3b82f6; margin-top:6px;">&#9888; Transfer tepat sesuai nominal dan upload bukti pembayaran di halaman pesanan.</p>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- FOOTER                                              --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <div style="margin-top:28px; border-top:1px solid #e2e8f0; padding-top:14px;">
        <table class="footer-table">
            <tr>
                <td class="footer-left">
                    <strong>{{ $storeName }}</strong><br>
                    {{ $storeAddress }}<br>
                    {{ $storePhone }} &middot; {{ $storeEmail }}<br>
                    Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB &mdash; Dokumen ini digenerate otomatis oleh sistem.
                </td>
                <td style="text-align:right; vertical-align:bottom; width:200px;">
                    @if($isLunas)
                        <span class="big-stamp big-lunas">LUNAS</span>
                    @elseif($isBatal)
                        <span class="big-stamp big-batal">BATAL</span>
                    @else
                        <span class="big-stamp big-belum">BELUM<br>LUNAS</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

</div>
</body>
</html>
