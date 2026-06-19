<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Affiliate</title>
</head>
<body style="margin:0;padding:0;background:#eef2ff;font-family:'Segoe UI',-apple-system,Arial,sans-serif;color:#1e293b;">
<div style="max-width:620px;margin:0 auto;padding:32px 16px 48px;">
    <div style="text-align:center;padding-bottom:20px;">
        <span style="font-size:20px;font-weight:800;color:#2563eb;letter-spacing:-0.5px;">Jaya PC</span><span style="font-size:20px;font-weight:400;color:#475569;"> Jakarta</span>
    </div>
    <div style="background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 4px 32px rgba(37,99,235,0.10);border:1px solid #dde4f8;">
        <div style="background:linear-gradient(135deg,{{ $status === 'active' ? '#7c3aed 0%,#6d28d9' : '#dc2626 0%,#b91c1c' }} 100%);padding:36px 40px;text-align:center;">
            <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:28px;line-height:60px;">
                {{ $status === 'active' ? '🎉' : '⚠️' }}
            </div>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">
                {{ $status === 'active' ? 'Pendaftaran Affiliate Disetujui!' : 'Status Affiliate Diperbarui' }}
            </h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.82);font-size:14px;">
                {{ $status === 'active' ? 'Selamat bergabung di program affiliate Jaya PC' : 'Ada perubahan status pada akun affiliate kamu' }}
            </p>
        </div>
        <div style="padding:36px 40px;">
            <p style="margin:0 0 6px;font-size:15px;">Halo <strong>{{ $user->name }}</strong>,</p>
            @if($status === 'active')
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">Selamat! Pendaftaran affiliate kamu telah disetujui. Kamu sekarang bisa mulai berbagi link referral dan menghasilkan komisi dari setiap pembelian yang berhasil.</p>
            <div style="background:#f5f3ff;border:1px solid #ede9fe;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#7c3aed;letter-spacing:0.5px;text-transform:uppercase;">Langkah Selanjutnya</p>
                <ul style="margin:0;padding-left:18px;font-size:14px;color:#475569;line-height:1.8;">
                    <li>Login ke akun kamu</li>
                    <li>Buka Dashboard Affiliate</li>
                    <li>Salin link referral kamu dan mulai bagikan</li>
                </ul>
            </div>
            <div style="text-align:center;">
                <a href="{{ url('/affiliate-dashboard') }}" style="display:inline-block;background:linear-gradient(135deg,#7c3aed,#6d28d9);color:#fff;text-decoration:none;padding:14px 32px;border-radius:10px;font-size:15px;font-weight:600;">Buka Dashboard Affiliate</a>
            </div>
            @else
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">Akun affiliate kamu saat ini berstatus <strong>ditangguhkan</strong>. Akses ke dashboard affiliate sementara tidak tersedia. Jika kamu merasa ini adalah kesalahan, silakan hubungi tim kami.</p>
            <div style="text-align:center;">
                <a href="{{ url('/contact') }}" style="display:inline-block;background:#dc2626;color:#fff;text-decoration:none;padding:14px 32px;border-radius:10px;font-size:15px;font-weight:600;">Hubungi Kami</a>
            </div>
            @endif
        </div>
        <div style="padding:20px 40px;border-top:1px solid #f1f5f9;text-align:center;">
            <p style="margin:0;font-size:12px;color:#94a3b8;">Email ini dikirim otomatis oleh sistem Jaya PC Jakarta. Jangan balas email ini.</p>
        </div>
    </div>
</div>
</body>
</html>
