<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lamaran Baru Diterima</title>
</head>
<body style="margin:0;padding:0;background:#eef2ff;font-family:'Segoe UI',-apple-system,Arial,sans-serif;color:#1e293b;">

<div style="max-width:620px;margin:0 auto;padding:32px 16px 48px;">

    <!-- Brand -->
    <div style="text-align:center;padding-bottom:20px;">
        <span style="font-size:20px;font-weight:800;color:#2563eb;letter-spacing:-0.5px;">{{ \App\Models\StoreSetting::get('store_name', config('app.name')) }}</span>
    </div>

    <!-- Card -->
    <div style="background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 4px 32px rgba(37,99,235,0.10);border:1px solid #dde4f8;">

        <!-- Header -->
        <div style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);padding:36px 40px;text-align:center;">
            <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:28px;line-height:60px;">📋</div>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">Lamaran Baru Masuk!</h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.82);font-size:14px;">Ada pelamar baru untuk posisi di bawah ini</p>
        </div>

        <!-- Body -->
        <div style="padding:32px 40px;">

            <!-- Posisi -->
            <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:16px 20px;margin-bottom:24px;text-align:center;">
                <p style="margin:0 0 4px;font-size:12px;font-weight:700;color:#2563eb;letter-spacing:0.5px;text-transform:uppercase;">Posisi yang Dilamar</p>
                <p style="margin:0;font-size:18px;font-weight:700;color:#1e40af;">{{ $application->posting->title }}</p>
            </div>

            <!-- Data Pelamar -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 14px;font-size:13px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;text-transform:uppercase;">Data Pelamar</p>
                <table style="width:100%;border-collapse:collapse;">
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#64748b;width:40%;">Nama</td>
                        <td style="padding:6px 0;font-size:14px;font-weight:600;color:#1e293b;">{{ $application->name }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#64748b;">Email</td>
                        <td style="padding:6px 0;font-size:14px;color:#1e293b;">{{ $application->email }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#64748b;">Telepon</td>
                        <td style="padding:6px 0;font-size:14px;color:#1e293b;">{{ $application->phone }}</td>
                    </tr>
                    @if($application->portfolio_url)
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#64748b;">Portofolio</td>
                        <td style="padding:6px 0;font-size:14px;"><a href="{{ $application->portfolio_url }}" style="color:#2563eb;">{{ $application->portfolio_url }}</a></td>
                    </tr>
                    @endif
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#64748b;">Dikirim pada</td>
                        <td style="padding:6px 0;font-size:14px;color:#1e293b;">{{ $application->created_at->translatedFormat('d F Y, H:i') }} WIB</td>
                    </tr>
                </table>
            </div>

            @if($application->cover_letter)
            <!-- Cover Letter -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;text-transform:uppercase;">Cover Letter</p>
                <p style="margin:0;font-size:14px;color:#475569;line-height:1.7;white-space:pre-wrap;">{{ $application->cover_letter }}</p>
            </div>
            @endif

            <p style="margin:0 0 20px;font-size:14px;color:#475569;line-height:1.6;">CV pelamar tersimpan di sistem. Silakan login ke panel admin untuk melihat detail lamaran dan mengunduh CV.</p>

            <!-- CTA -->
            <div style="text-align:center;">
                <a href="{{ url('/careers/job-applications') }}" style="display:inline-block;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#ffffff;font-size:15px;font-weight:700;padding:14px 32px;border-radius:10px;text-decoration:none;letter-spacing:0.3px;">Lihat Lamaran di Admin Panel</a>
            </div>
        </div>

        <!-- Footer -->
        <div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:20px 40px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#94a3b8;">Email ini dikirim secara otomatis. Jangan balas email ini.</p>
        </div>
    </div>
</div>
</body>
</html>
