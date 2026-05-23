<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Diproses</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; color: #111827; margin: 0; padding: 0; }
        .wrap { max-width: 600px; margin: 32px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .header { background: #7c3aed; padding: 32px; text-align: center; color: #fff; }
        .header h1 { margin: 0; font-size: 22px; }
        .body { padding: 32px; }
        .info { background: #f5f3ff; border-radius: 8px; padding: 16px; margin: 20px 0; border-left: 4px solid #7c3aed; }
        .steps { margin: 20px 0; }
        .step { display: flex; gap: 12px; margin-bottom: 12px; align-items: flex-start; }
        .step-num { background: #7c3aed; color: #fff; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; flex-shrink: 0; }
        .btn { display: block; width: fit-content; margin: 24px auto 0; background: #7c3aed; color: #fff; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #9ca3af; border-top: 1px solid #f3f4f6; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <h1>⚙️ Pesananmu Sedang Diproses!</h1>
        <p style="margin:8px 0 0;opacity:.9;font-size:14px;">Tim kami sedang menyiapkan pesananmu</p>
    </div>
    <div class="body">
        <p>Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
        <p>Pembayaranmu untuk pesanan <strong>{{ $order->order_number }}</strong> telah dikonfirmasi dan pesananmu sedang kami siapkan untuk pengiriman.</p>

        <div class="info">
            <p style="margin:0;font-size:14px;"><strong>No. Pesanan:</strong> {{ $order->order_number }}</p>
            <p style="margin:6px 0 0;font-size:14px;"><strong>Total:</strong> Rp {{ number_format($order->grand_total, 0, ',', '.') }}</p>
            @if($order->courier)
            <p style="margin:6px 0 0;font-size:14px;"><strong>Kurir:</strong> {{ $order->courier }} {{ $order->courier_service }}</p>
            @endif
        </div>

        <div class="steps">
            <p style="font-size:14px;font-weight:700;margin-bottom:12px;">Apa yang terjadi selanjutnya?</p>
            <div class="step">
                <div class="step-num">1</div>
                <div style="font-size:14px;color:#374151;">Tim kami sedang mengemas produkmu dengan hati-hati.</div>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <div style="font-size:14px;color:#374151;">Paket akan diserahkan ke kurir {{ $order->courier ?? 'pengiriman' }}.</div>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <div style="font-size:14px;color:#374151;">Kamu akan menerima email dengan nomor resi saat paket dikirim.</div>
            </div>
        </div>

        <a href="{{ url('/order/' . $order->order_number) }}" class="btn">Pantau Status Pesanan</a>
    </div>
    <div class="footer">&copy; {{ date('Y') }} Jaya PC Jakarta — Email ini dikirim otomatis, mohon tidak membalas.</div>
</div>
</body>
</html>
