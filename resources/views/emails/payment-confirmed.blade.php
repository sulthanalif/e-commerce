<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembayaran Dikonfirmasi</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; color: #111827; margin: 0; padding: 0; }
        .wrap { max-width: 600px; margin: 32px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .header { background: #16a34a; padding: 32px; text-align: center; color: #fff; }
        .header h1 { margin: 0; font-size: 22px; }
        .body { padding: 32px; }
        .info { background: #f0fdf4; border-radius: 8px; padding: 16px; margin: 20px 0; border-left: 4px solid #16a34a; }
        .btn { display: block; width: fit-content; margin: 24px auto 0; background: #16a34a; color: #fff; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #9ca3af; border-top: 1px solid #f3f4f6; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <h1>💚 Pembayaran Dikonfirmasi!</h1>
    </div>
    <div class="body">
        <p>Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
        <p>Pembayaran untuk pesanan <strong>{{ $order->order_number }}</strong> telah kami konfirmasi. Pesananmu sedang kami proses.</p>
        <div class="info">
            <p style="margin:0;font-size:14px;"><strong>No. Pesanan:</strong> {{ $order->order_number }}</p>
            <p style="margin:6px 0 0;font-size:14px;"><strong>Total:</strong> Rp {{ number_format($order->grand_total, 0, ',', '.') }}</p>
            <p style="margin:6px 0 0;font-size:14px;"><strong>Status:</strong> Pembayaran Dikonfirmasi → Sedang Diproses</p>
        </div>
        <p style="font-size:14px;color:#6b7280;">Kami akan mengirimkan nomor resi setelah pesananmu dikirim. Pantau status pesanan melalui link di bawah.</p>
        <a href="{{ url('/order/' . $order->order_number) }}" class="btn">Pantau Status Pesanan</a>
    </div>
    <div class="footer">&copy; {{ date('Y') }} Jaya PC Jakarta</div>
</div>
</body>
</html>
