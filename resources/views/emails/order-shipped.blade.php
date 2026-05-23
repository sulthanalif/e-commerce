<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Dikirim</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; color: #111827; margin: 0; padding: 0; }
        .wrap { max-width: 600px; margin: 32px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .header { background: #0ea5e9; padding: 32px; text-align: center; color: #fff; }
        .header h1 { margin: 0; font-size: 22px; }
        .body { padding: 32px; }
        .tracking-box { background: #eff6ff; border-radius: 8px; padding: 20px; margin: 20px 0; text-align: center; }
        .tracking-box .resi { font-size: 24px; font-weight: 800; color: #1e40af; letter-spacing: 2px; margin: 8px 0; }
        .btn { display: block; width: fit-content; margin: 24px auto 0; background: #0ea5e9; color: #fff; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #9ca3af; border-top: 1px solid #f3f4f6; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <h1>🚚 Pesanan Sedang Dikirim!</h1>
    </div>
    <div class="body">
        <p>Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
        <p>Yeay! Pesananmu <strong>{{ $order->order_number }}</strong> sudah dalam perjalanan menuju alamatmu.</p>

        @if($order->tracking_number)
        <div class="tracking-box">
            <p style="margin:0;color:#6b7280;font-size:13px;">NOMOR RESI</p>
            <div class="resi">{{ $order->tracking_number }}</div>
            <p style="margin:4px 0 0;color:#374151;font-size:14px;">{{ $order->courier }} {{ $order->courier_service }}</p>
            @if($order->estimated_days)
            <p style="margin:4px 0 0;color:#9ca3af;font-size:13px;">Estimasi tiba: {{ $order->estimated_days }}</p>
            @endif
        </div>
        @endif

        <p style="font-size:14px;color:#6b7280;">Gunakan nomor resi di atas untuk melacak paketmu di website kurir. Setelah menerima paket, jangan lupa konfirmasi penerimaan.</p>
        <a href="{{ url('/order/' . $order->order_number) }}" class="btn">Lihat Detail & Konfirmasi Penerimaan</a>
    </div>
    <div class="footer">&copy; {{ date('Y') }} Jaya PC Jakarta</div>
</div>
</body>
</html>
