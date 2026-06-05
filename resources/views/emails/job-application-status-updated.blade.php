<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Status Lamaran</title>
</head>
<body style="margin:0;padding:0;background:#eef2ff;font-family:'Segoe UI',-apple-system,Arial,sans-serif;color:#1e293b;">

<div style="max-width:620px;margin:0 auto;padding:32px 16px 48px;">

    <!-- Brand -->
    <div style="text-align:center;padding-bottom:20px;">
        <span style="font-size:20px;font-weight:800;color:#2563eb;letter-spacing:-0.5px;">{{ \App\Models\StoreSetting::get('store_name', config('app.name')) }}</span>
    </div>

    <!-- Card -->
    <div style="background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 4px 32px rgba(37,99,235,0.10);border:1px solid #dde4f8;">

        @php
            $status = $application->status;
            $isAccepted  = $status === 'accepted';
            $isRejected  = $status === 'rejected';
            $isReviewing = $status === 'reviewing';

            $headerBg    = $isAccepted ? 'linear-gradient(135deg,#16a34a 0%,#15803d 100%)'
                         : ($isRejected ? 'linear-gradient(135deg,#dc2626 0%,#b91c1c 100%)'
                         : 'linear-gradient(135deg,#d97706 0%,#b45309 100%)');

            $emoji       = $isAccepted ? '🎉' : ($isRejected ? '📋' : '🔍');

            $headline    = $isAccepted  ? 'Selamat, Lamaran Anda Diterima!'
                         : ($isRejected ? 'Terima Kasih atas Lamaran Anda'
                         : 'Lamaran Anda Sedang Ditinjau');

            $subheadline = $isAccepted  ? 'Tim kami akan segera menghubungi Anda untuk langkah selanjutnya.'
                         : ($isRejected ? 'Kami menghargai waktu dan usaha yang Anda berikan.'
                         : 'Proses seleksi sedang berjalan. Kami akan menghubungi Anda segera.');

            $badgeBg     = $isAccepted ? '#dcfce7' : ($isRejected ? '#fee2e2' : '#fef3c7');
            $badgeBorder = $isAccepted ? '#86efac' : ($isRejected ? '#fca5a5' : '#fde68a');
            $badgeColor  = $isAccepted ? '#15803d' : ($isRejected ? '#b91c1c' : '#b45309');
            $badgeLabel  = $isAccepted ? 'DITERIMA' : ($isRejected ? 'TIDAK LOLOS SELEKSI' : 'SEDANG DITINJAU');
        @endphp

        <!-- Header -->
        <div style="background:{{ $headerBg }};padding:36px 40px;text-align:center;">
            <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:28px;line-height:60px;">{{ $emoji }}</div>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">{{ $headline }}</h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:14px;">{{ $subheadline }}</p>
        </div>

        <!-- Body -->
        <div style="padding:32px 40px;">

            <p style="margin:0 0 24px;font-size:15px;color:#475569;line-height:1.7;">
                Halo <strong>{{ $application->name }}</strong>,
            </p>
            <p style="margin:0 0 24px;font-size:15px;color:#475569;line-height:1.7;">
                Berikut adalah pembaruan status lamaran Anda untuk posisi
                <strong>{{ $application->posting->title }}</strong>.
            </p>

            <!-- Status Badge -->
            <div style="background:{{ $badgeBg }};border:1px solid {{ $badgeBorder }};border-radius:12px;padding:16px 20px;margin-bottom:24px;text-align:center;">
                <p style="margin:0 0 4px;font-size:12px;font-weight:700;color:{{ $badgeColor }};letter-spacing:0.5px;text-transform:uppercase;">Status Lamaran</p>
                <p style="margin:0;font-size:20px;font-weight:800;color:{{ $badgeColor }};">{{ $badgeLabel }}</p>
            </div>

            <!-- Detail Lamaran -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 14px;font-size:13px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;text-transform:uppercase;">Detail Lamaran</p>
                <table style="width:100%;border-collapse:collapse;">
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#64748b;width:40%;">Posisi</td>
                        <td style="padding:6px 0;font-size:14px;font-weight:600;color:#1e293b;">{{ $application->posting->title }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#64748b;">Nama</td>
                        <td style="padding:6px 0;font-size:14px;color:#1e293b;">{{ $application->name }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#64748b;">Email</td>
                        <td style="padding:6px 0;font-size:14px;color:#1e293b;">{{ $application->email }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#64748b;">Diperbarui</td>
                        <td style="padding:6px 0;font-size:14px;color:#1e293b;">{{ $application->updated_at->translatedFormat('d F Y, H:i') }} WIB</td>
                    </tr>
                </table>
            </div>

            @if($application->admin_notes)
            <!-- Catatan dari Tim -->
            <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#2563eb;letter-spacing:0.5px;text-transform:uppercase;">Catatan dari Tim HRD</p>
                <p style="margin:0;font-size:14px;color:#1e40af;line-height:1.7;white-space:pre-wrap;">{{ $application->admin_notes }}</p>
            </div>
            @endif

            @if($isAccepted)
            @if($application->interview_at || $application->interview_location || $application->interview_notes)
            <!-- Info Wawancara -->
            <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 14px;font-size:13px;font-weight:700;color:#15803d;letter-spacing:0.5px;text-transform:uppercase;">Informasi Wawancara</p>
                <table style="width:100%;border-collapse:collapse;">
                    @if($application->interview_at)
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#166534;width:40%;font-weight:600;">📅 Tanggal & Waktu</td>
                        <td style="padding:6px 0;font-size:14px;font-weight:700;color:#14532d;">
                            {{ $application->interview_at->translatedFormat('l, d F Y') }}<br>
                            <span style="font-size:13px;font-weight:400;">Pukul {{ $application->interview_at->format('H:i') }} WIB</span>
                        </td>
                    </tr>
                    @endif
                    @if($application->interview_location)
                    <tr>
                        <td style="padding:6px 0;font-size:14px;color:#166534;font-weight:600;">📍 Tempat / Link</td>
                        <td style="padding:6px 0;font-size:14px;color:#14532d;">
                            @if(str_starts_with($application->interview_location, 'http'))
                                <a href="{{ $application->interview_location }}" style="color:#16a34a;word-break:break-all;">{{ $application->interview_location }}</a>
                            @else
                                {{ $application->interview_location }}
                            @endif
                        </td>
                    </tr>
                    @endif
                    @if($application->interview_notes)
                    <tr>
                        <td style="padding:8px 0 2px;font-size:14px;color:#166534;font-weight:600;vertical-align:top;">📝 Keterangan</td>
                        <td style="padding:8px 0 2px;font-size:14px;color:#14532d;line-height:1.7;white-space:pre-wrap;">{{ $application->interview_notes }}</td>
                    </tr>
                    @endif
                </table>
            </div>
            @else
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.7;">
                Tim HRD kami akan segera menghubungi Anda melalui email atau nomor telepon yang terdaftar untuk informasi lebih lanjut.
            </p>
            @endif
            @elseif($isRejected)
            <p style="margin:0 0 8px;font-size:14px;color:#475569;line-height:1.7;">
                Meskipun kali ini belum berhasil, kami sangat menghargai ketertarikan Anda untuk bergabung bersama kami. Jangan menyerah — pantau terus lowongan terbaru kami dan coba lagi di kesempatan berikutnya.
            </p>
            @endif

            @if(!$isRejected)
            <!-- CTA -->
            <div style="text-align:center;margin-top:24px;">
                <a href="{{ url('/careers') }}" style="display:inline-block;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#ffffff;font-size:15px;font-weight:700;padding:14px 32px;border-radius:10px;text-decoration:none;letter-spacing:0.3px;">Lihat Lowongan Lainnya</a>
            </div>
            @endif
        </div>

        <!-- Footer -->
        <div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:20px 40px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#94a3b8;">Email ini dikirim secara otomatis. Jangan balas email ini.</p>
            <p style="margin:4px 0 0;font-size:12px;color:#94a3b8;">© {{ date('Y') }} {{ \App\Models\StoreSetting::get('store_name', config('app.name')) }}. All rights reserved.</p>
        </div>
    </div>
</div>
</body>
</html>
