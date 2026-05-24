<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email</title>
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
            <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:28px;line-height:60px;">📧</div>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">Verifikasi Alamat Email</h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.82);font-size:14px;">Satu langkah lagi untuk mengaktifkan akunmu</p>
        </div>

        <!-- Body -->
        <div style="padding:36px 40px;">
            <p style="margin:0 0 6px;font-size:15px;">Halo <strong>{{ $user->name }}</strong>,</p>
            <p style="margin:0 0 28px;font-size:14px;color:#475569;line-height:1.6;">Terima kasih telah mendaftar di Jaya PC Jakarta. Klik tombol di bawah untuk memverifikasi alamat email dan mengaktifkan akunmu.</p>

            <!-- CTA Button -->
            <div style="text-align:center;margin-bottom:32px;">
                <a href="{{ $verificationUrl }}" style="display:inline-block;background:#2563eb;color:#ffffff;padding:16px 40px;border-radius:10px;text-decoration:none;font-weight:700;font-size:16px;letter-spacing:0.2px;">Verifikasi Email Sekarang</a>
            </div>

            <!-- Fallback URL -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px 20px;margin-bottom:24px;">
                <p style="margin:0 0 6px;font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">Tombol tidak berfungsi?</p>
                <p style="margin:0 0 8px;font-size:13px;color:#475569;">Salin dan tempel URL berikut ke browser kamu:</p>
                <p style="margin:0;font-size:12px;color:#2563eb;word-break:break-all;line-height:1.5;">{{ $verificationUrl }}</p>
            </div>

            <p style="font-size:13px;color:#94a3b8;text-align:center;line-height:1.6;margin:0;">Link verifikasi ini hanya berlaku selama <strong>60 menit</strong>.<br>Jika kamu tidak mendaftar di Jaya PC Jakarta, abaikan email ini.</p>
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
