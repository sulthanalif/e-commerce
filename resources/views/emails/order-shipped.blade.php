<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Dikirim</title>
</head>
<body style="margin:0;padding:0;background:#eef2ff;font-family:'Segoe UI',-apple-system,Arial,sans-serif;color:#1e293b;">

<div style="max-width:620px;margin:0 auto;padding:32px 16px 48px;">

    <!-- Brand -->
    <div style="text-align:center;padding-bottom:20px;">
        <span style="font-size:20px;font-weight:800;color:#2563eb;letter-spacing:-0.5px;">Jaya PC</span><span style="font-size:20px;font-weight:400;color:#475569;"> Jakarta</span>
    </div>

    <!-- Card -->
    <div style="background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 4px 32px rgba(37,99,235,0.10);border:1px solid #dde4f8;">

        <!-- Header -->
        <div style="background:linear-gradient(135deg,#0284c7 0%,#0369a1 100%);padding:36px 40px;text-align:center;">
            <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:28px;line-height:60px;">🚚</div>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">Pesananmu Sedang Dikirim!</h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.82);font-size:14px;">Paketmu sudah dalam perjalanan menuju alamatmu</p>
        </div>

        <!-- Status badge -->
        <div style="background:#f0f9ff;border-bottom:1px solid #bae6fd;padding:10px 40px;text-align:center;">
            <span style="display:inline-block;background:#e0f2fe;color:#0369a1;font-size:12px;font-weight:700;padding:4px 14px;border-radius:999px;letter-spacing:0.3px;">🚚 DIKIRIM</span>
        </div>

        <!-- Body -->
        <div style="padding:32px 40px;">
            <p style="margin:0 0 6px;font-size:15px;">Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">Yeay! Pesananmu <strong>{{ $order->order_number }}</strong> sudah dalam perjalanan menuju alamatmu. Segera cek statusnya dengan nomor resi di bawah.</p>

            @if($order->tracking_number)
            <!-- Tracking Box -->
            <div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:12px;padding:24px;margin-bottom:24px;text-align:center;">
                <p style="margin:0 0 6px;font-size:12px;font-weight:700;color:#0369a1;letter-spacing:1px;text-transform:uppercase;">Nomor Resi</p>
                <p style="margin:0;font-size:26px;font-weight:800;color:#0284c7;letter-spacing:3px;font-family:monospace;">{{ $order->tracking_number }}</p>
                <p style="margin:8px 0 0;font-size:14px;color:#334155;">{{ $order->courier }} {{ $order->courier_service }}</p>
                @if($order->estimated_days)
                <p style="margin:4px 0 0;font-size:13px;color:#64748b;">Estimasi tiba: <strong>{{ $order->estimated_days }}</strong></p>
                @endif
            </div>
            @endif

            <!-- Shipping Address -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;text-transform:uppercase;">Dikirim Ke</p>
                <p style="margin:0;font-size:14px;font-weight:600;color:#1e293b;">{{ $order->receiver_name }}</p>
                <p style="margin:4px 0 0;font-size:13px;color:#64748b;line-height:1.5;">{{ $order->receiver_address }}, {{ $order->receiver_phone }}</p>
            </div>

            <p style="font-size:14px;color:#475569;line-height:1.6;margin:0 0 32px;">Setelah menerima paket, jangan lupa konfirmasi penerimaan di halaman pesananmu agar pesanan ditandai selesai.</p>

            <!-- CTA -->
            <div style="text-align:center;">
                <a href="{{ url('/order/' . $order->order_number) }}" style="display:inline-block;background:#2563eb;color:#ffffff;padding:14px 36px;border-radius:10px;text-decoration:none;font-weight:700;font-size:15px;letter-spacing:0.2px;">Lihat Detail &amp; Konfirmasi Penerimaan</a>
            </div>
        </div>

        <!-- Footer inside card -->
        <div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:20px 40px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#94a3b8;line-height:1.6;">Email ini dikirim otomatis oleh sistem Jaya PC Jakarta.<br>Mohon tidak membalas email ini.</p>
        </div>
    </div>

    <p style="text-align:center;font-size:12px;color:#94a3b8;margin:20px 0 0;">&copy; {{ date('Y') }} Jaya PC Jakarta. All rights reserved.</p>
</div>
</body>
</html>
