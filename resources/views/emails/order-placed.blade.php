<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; color: #111827; margin: 0; padding: 0; }
        .wrap { max-width: 600px; margin: 32px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .header { background: #0ea5e9; padding: 32px; text-align: center; color: #fff; }
        .header h1 { margin: 0; font-size: 22px; }
        .body { padding: 32px; }
        .status-badge { display: inline-block; background: #fef3c7; color: #92400e; padding: 4px 12px; border-radius: 999px; font-size: 13px; font-weight: 700; margin-bottom: 16px; }
        .order-info { background: #f9fafb; border-radius: 8px; padding: 16px; margin: 20px 0; }
        .order-info p { margin: 6px 0; font-size: 14px; }
        .order-info strong { color: #374151; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th { background: #f3f4f6; padding: 10px; text-align: left; font-size: 13px; color: #6b7280; }
        td { padding: 10px; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
        .total-row td { font-weight: 700; background: #f0f9ff; color: #0ea5e9; }
        .bank-card { background: #eff6ff; border-radius: 8px; padding: 16px; margin: 20px 0; }
        .bank-card h3 { margin: 0 0 12px; font-size: 15px; color: #1e40af; }
        .bank-item { margin: 8px 0; font-size: 14px; }
        .btn { display: block; width: fit-content; margin: 24px auto 0; background: #0ea5e9; color: #fff; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #9ca3af; border-top: 1px solid #f3f4f6; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <h1>✅ Pesanan Berhasil Dibuat!</h1>
        <p style="margin:8px 0 0;opacity:.9;font-size:14px;">Terima kasih telah berbelanja di Jaya PC</p>
    </div>
    <div class="body">
        <span class="status-badge">Menunggu Pembayaran</span>
        <p>Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
        <p>Pesananmu telah berhasil dibuat. Silakan lakukan pembayaran sesuai informasi di bawah agar pesananmu segera diproses.</p>

        <div class="order-info">
            <p><strong>No. Pesanan:</strong> {{ $order->order_number }}</p>
            <p><strong>Tanggal:</strong> {{ $order->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
            <p><strong>Metode Pembayaran:</strong> {{ $order->payment_method }}</p>
            @if($order->courier)
            <p><strong>Kurir:</strong> {{ $order->courier }} {{ $order->courier_service }} (estimasi {{ $order->estimated_days }})</p>
            @endif
        </div>

        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th style="text-align:center">Qty</th>
                    <th style="text-align:right">Harga</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}<br><small style="color:#9ca3af">{{ $item->sku_code }}</small></td>
                    <td style="text-align:center">{{ $item->quantity }}</td>
                    <td style="text-align:right">Rp {{ number_format($item->price_at_purchase * $item->quantity, 0, ',', '.') }}</td>
                </tr>
                @endforeach
                <tr>
                    <td colspan="2">Subtotal Produk</td>
                    <td style="text-align:right">Rp {{ number_format($order->total_product_price, 0, ',', '.') }}</td>
                </tr>
                @if($order->voucher_discount > 0)
                <tr>
                    <td colspan="2">Diskon Voucher ({{ $order->voucher_code }})</td>
                    <td style="text-align:right;color:#16a34a">-Rp {{ number_format($order->voucher_discount, 0, ',', '.') }}</td>
                </tr>
                @endif
                <tr>
                    <td colspan="2">
                        Ongkos Kirim
                        @if($order->shipping_voucher_code && $order->shipping_cost == 0)
                            <small style="color:#16a34a;display:block;">Gratis via {{ $order->shipping_voucher_code }}</small>
                        @endif
                    </td>
                    <td style="text-align:right{{ $order->shipping_cost == 0 ? ';color:#16a34a' : '' }}">
                        {{ $order->shipping_cost > 0 ? 'Rp ' . number_format($order->shipping_cost, 0, ',', '.') : 'GRATIS' }}
                    </td>
                </tr>
                <tr class="total-row">
                    <td colspan="2">TOTAL</td>
                    <td style="text-align:right">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        @php
            $bankAccounts = json_decode(\App\Models\StoreSetting::get('bank_accounts', '[]'), true) ?? [];
        @endphp
        @if(count($bankAccounts) > 0)
        <div class="bank-card">
            <h3>💳 Informasi Pembayaran</h3>
            @foreach($bankAccounts as $bank)
            <div class="bank-item">
                <strong>{{ $bank['bank'] }}</strong>: {{ $bank['account_number'] }} a.n. {{ $bank['account_name'] }}
            </div>
            @endforeach
            <p style="font-size:13px;color:#6b7280;margin:12px 0 0;">
                Harap transfer tepat sesuai nominal dan upload bukti pembayaran melalui link di bawah.
            </p>
        </div>
        @endif

        <a href="{{ url('/order/' . $order->order_number) }}" class="btn">Lihat Detail Pesanan & Upload Bukti Bayar</a>
    </div>
    <div class="footer">
        &copy; {{ date('Y') }} Jaya PC Jakarta — Jl. Raya Jakarta, DKI Jakarta<br>
        Email ini dikirim otomatis, mohon tidak membalas.
    </div>
</div>
</body>
</html>
