<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Penarikan Dana</title>
</head>
<body style="margin:0;padding:0;background:#eef2ff;font-family:'Segoe UI',-apple-system,Arial,sans-serif;color:#1e293b;">
<div style="max-width:620px;margin:0 auto;padding:32px 16px 48px;">
    <div style="text-align:center;padding-bottom:20px;">
        <span style="font-size:20px;font-weight:800;color:#2563eb;letter-spacing:-0.5px;">Jaya PC</span><span style="font-size:20px;font-weight:400;color:#475569;"> Jakarta</span>
    </div>
    <div style="background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 4px 32px rgba(37,99,235,0.10);border:1px solid #dde4f8;">
        @php
            $config = match($withdrawal->status) {
                'approved' => ['bg' => '#059669 0%,#047857', 'icon' => '✅', 'title' => 'Penarikan Dana Disetujui', 'sub' => 'Dana kamu sedang diproses'],
                'rejected' => ['bg' => '#dc2626 0%,#b91c1c', 'icon' => '❌', 'title' => 'Penarikan Dana Ditolak', 'sub' => 'Ada kendala pada permintaan penarikanmu'],
                'paid'     => ['bg' => '#2563eb 0%,#1d4ed8', 'icon' => '💸', 'title' => 'Dana Sudah Ditransfer!', 'sub' => 'Penarikan dana berhasil diproses'],
                default    => ['bg' => '#64748b 0%,#475569', 'icon' => '🔔', 'title' => 'Update Penarikan Dana', 'sub' => ''],
            };
        @endphp
        <div style="background:linear-gradient(135deg,{{ $config['bg'] }} 100%);padding:36px 40px;text-align:center;">
            <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:28px;line-height:60px;">{{ $config['icon'] }}</div>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">{{ $config['title'] }}</h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.82);font-size:14px;">{{ $config['sub'] }}</p>
        </div>
        <div style="padding:36px 40px;">
            <p style="margin:0 0 6px;font-size:15px;">Halo <strong>{{ $user->name }}</strong>,</p>
            @if($withdrawal->status === 'approved')
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">Permintaan penarikan dana kamu telah disetujui. Tim kami akan segera memproses transfer ke rekening yang terdaftar.</p>
            @elseif($withdrawal->status === 'rejected')
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">Permintaan penarikan dana kamu tidak dapat diproses. Silakan periksa catatan dari admin dan ajukan kembali jika diperlukan.</p>
            @else
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">Dana penarikan kamu telah berhasil ditransfer ke rekening yang terdaftar. Silakan cek rekening bankmu dalam 1-2 hari kerja.</p>
            @endif
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;text-transform:uppercase;">Detail Penarikan</p>
                <table style="width:100%;border-collapse:collapse;">
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;width:45%;">Jumlah</td>
                        <td style="padding:5px 0;font-size:14px;font-weight:700;color:#1e293b;">Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Bank</td>
                        <td style="padding:5px 0;font-size:14px;color:#1e293b;">{{ $withdrawal->bank_name }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">No. Rekening</td>
                        <td style="padding:5px 0;font-size:14px;color:#1e293b;">{{ $withdrawal->bank_account_number }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Atas Nama</td>
                        <td style="padding:5px 0;font-size:14px;color:#1e293b;">{{ $withdrawal->bank_account_name }}</td>
                    </tr>
                    @if($withdrawal->admin_note)
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Catatan Admin</td>
                        <td style="padding:5px 0;font-size:14px;color:#dc2626;">{{ $withdrawal->admin_note }}</td>
                    </tr>
                    @endif
                </table>
            </div>
            <div style="text-align:center;">
                <a href="{{ url('/affiliate-dashboard/withdrawals') }}" style="display:inline-block;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;text-decoration:none;padding:14px 32px;border-radius:10px;font-size:15px;font-weight:600;">Lihat Riwayat Penarikan</a>
            </div>
        </div>
        <div style="padding:20px 40px;border-top:1px solid #f1f5f9;text-align:center;">
            <p style="margin:0;font-size:12px;color:#94a3b8;">Email ini dikirim otomatis oleh sistem Jaya PC Jakarta. Jangan balas email ini.</p>
        </div>
    </div>
</div>
</body>
</html>
