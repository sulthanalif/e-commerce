<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Dikonfirmasi</title>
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
        <div style="background:linear-gradient(135deg,#16a34a 0%,#15803d 100%);padding:36px 40px;text-align:center;">
            <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:28px;line-height:60px;">✅</div>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">Pembayaran Dikonfirmasi!</h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.82);font-size:14px;">Pesananmu sedang kami siapkan</p>
        </div>

        <!-- Status badge -->
        <div style="background:#f0fdf4;border-bottom:1px solid #bbf7d0;padding:10px 40px;text-align:center;">
            <span style="display:inline-block;background:#dcfce7;color:#15803d;font-size:12px;font-weight:700;padding:4px 14px;border-radius:999px;letter-spacing:0.3px;">✔ PEMBAYARAN DIKONFIRMASI</span>
        </div>

        <!-- Body -->
        <div style="padding:32px 40px;">
            <p style="margin:0 0 6px;font-size:15px;">Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">Pembayaran untuk pesananmu telah kami verifikasi. Pesananmu akan segera kami proses dan siapkan untuk pengiriman.</p>

            <!-- Order Info -->
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#15803d;letter-spacing:0.5px;text-transform:uppercase;">Detail Pesanan</p>
                <table style="width:100%;border-collapse:collapse;">
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;width:45%;">No. Pesanan</td>
                        <td style="padding:5px 0;font-size:14px;font-weight:600;color:#1e293b;">{{ $order->order_number }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Total</td>
                        <td style="padding:5px 0;font-size:15px;font-weight:700;color:#16a34a;">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Status</td>
                        <td style="padding:5px 0;font-size:14px;color:#1e293b;">Pembayaran Dikonfirmasi → Sedang Diproses</td>
                    </tr>
                    @if($order->courier)
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Kurir</td>
                        <td style="padding:5px 0;font-size:14px;color:#1e293b;">{{ $order->courier }} {{ $order->courier_service }}</td>
                    </tr>
                    @endif
                </table>
            </div>

            <p style="font-size:14px;color:#475569;line-height:1.6;margin:0 0 32px;">Kami akan mengirimkan email berikutnya berisi nomor resi setelah pesananmu dikirim. Pantau status pesanan secara real-time melalui tombol di bawah.</p>

            <!-- CTA -->
            <div style="text-align:center;">
                <a href="{{ url('/order/' . $order->order_number) }}" style="display:inline-block;background:#2563eb;color:#ffffff;padding:14px 36px;border-radius:10px;text-decoration:none;font-weight:700;font-size:15px;letter-spacing:0.2px;">Pantau Status Pesanan</a>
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
