<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Dibatalkan</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; color: #111827; margin: 0; padding: 0; }
        .wrap { max-width: 600px; margin: 32px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .header { background: #dc2626; padding: 32px; text-align: center; color: #fff; }
        .header h1 { margin: 0; font-size: 22px; }
        .body { padding: 32px; }
        .info { background: #fef2f2; border-radius: 8px; padding: 16px; margin: 20px 0; border-left: 4px solid #dc2626; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th { background: #f3f4f6; padding: 10px; text-align: left; font-size: 13px; color: #6b7280; }
        td { padding: 10px; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
        .btn { display: block; width: fit-content; margin: 24px auto 0; background: #374151; color: #fff; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px; }
        .btn-shop { display: block; width: fit-content; margin: 12px auto 0; background: #0ea5e9; color: #fff; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #9ca3af; border-top: 1px solid #f3f4f6; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <h1>❌ Pesanan Dibatalkan</h1>
        <p style="margin:8px 0 0;opacity:.9;font-size:14px;">Kami mohon maaf atas ketidaknyamanan ini</p>
    </div>
    <div class="body">
        <p>Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
        <p>Pesananmu dengan nomor <strong>{{ $order->order_number }}</strong> telah dibatalkan.</p>

        <div class="info">
            <p style="margin:0;font-size:14px;"><strong>No. Pesanan:</strong> {{ $order->order_number }}</p>
            <p style="margin:6px 0 0;font-size:14px;"><strong>Tanggal Pesanan:</strong> {{ $order->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
            <p style="margin:6px 0 0;font-size:14px;"><strong>Total:</strong> Rp {{ number_format($order->grand_total, 0, ',', '.') }}</p>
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
            </tbody>
        </table>

        <p style="font-size:14px;color:#6b7280;">
            Jika kamu sudah melakukan pembayaran, tim kami akan memproses refund dalam 3-7 hari kerja.
            Jika ada pertanyaan, hubungi kami melalui WhatsApp.
        </p>

        <a href="{{ url('/order/' . $order->order_number) }}" class="btn">Lihat Detail Pesanan</a>
        <a href="{{ url('/shop') }}" class="btn-shop">Belanja Lagi</a>
    </div>
    <div class="footer">&copy; {{ date('Y') }} Jaya PC Jakarta — Email ini dikirim otomatis, mohon tidak membalas.</div>
</div>
</body>
</html>
