<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Sedang Diproses</title>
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
        <div style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);padding:36px 40px;text-align:center;">
            <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:28px;line-height:60px;">⚙️</div>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">Pesananmu Sedang Diproses!</h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.82);font-size:14px;">Tim kami sedang menyiapkan pesananmu</p>
        </div>

        <!-- Status badge -->
        <div style="background:#eff6ff;border-bottom:1px solid #bfdbfe;padding:10px 40px;text-align:center;">
            <span style="display:inline-block;background:#dbeafe;color:#1e40af;font-size:12px;font-weight:700;padding:4px 14px;border-radius:999px;letter-spacing:0.3px;">⚙ DIPROSES</span>
        </div>

        <!-- Body -->
        <div style="padding:32px 40px;">
            <p style="margin:0 0 6px;font-size:15px;">Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">Pesananmu <strong>{{ $order->order_number }}</strong> sedang dalam tahap persiapan. Tim kami sedang mengemas produkmu dengan penuh perhatian.</p>

            <!-- Order Info -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;text-transform:uppercase;">Detail Pesanan</p>
                <table style="width:100%;border-collapse:collapse;">
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;width:45%;">No. Pesanan</td>
                        <td style="padding:5px 0;font-size:14px;font-weight:600;color:#1e293b;">{{ $order->order_number }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Total</td>
                        <td style="padding:5px 0;font-size:14px;font-weight:600;color:#1e293b;">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                    </tr>
                    @if($order->courier)
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Kurir</td>
                        <td style="padding:5px 0;font-size:14px;color:#1e293b;">{{ $order->courier }} {{ $order->courier_service }}</td>
                    </tr>
                    @endif
                </table>
            </div>

            <!-- Steps -->
            <p style="margin:0 0 16px;font-size:13px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;text-transform:uppercase;">Apa yang terjadi selanjutnya?</p>
            <div style="margin-bottom:24px;">
                <div style="display:flex;gap:14px;align-items:flex-start;margin-bottom:14px;">
                    <div style="width:28px;height:28px;min-width:28px;border-radius:50%;background:#2563eb;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;line-height:28px;text-align:center;">1</div>
                    <div style="font-size:14px;color:#475569;padding-top:4px;">Tim kami sedang mengemas produkmu dengan hati-hati.</div>
                </div>
                <div style="display:flex;gap:14px;align-items:flex-start;margin-bottom:14px;">
                    <div style="width:28px;height:28px;min-width:28px;border-radius:50%;background:#2563eb;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;line-height:28px;text-align:center;">2</div>
                    <div style="font-size:14px;color:#475569;padding-top:4px;">Paket akan diserahkan ke kurir {{ $order->courier ?? 'pengiriman' }}.</div>
                </div>
                <div style="display:flex;gap:14px;align-items:flex-start;">
                    <div style="width:28px;height:28px;min-width:28px;border-radius:50%;background:#2563eb;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;line-height:28px;text-align:center;">3</div>
                    <div style="font-size:14px;color:#475569;padding-top:4px;">Kamu akan menerima email berisi nomor resi saat paket dikirim.</div>
                </div>
            </div>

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
