@props(['title', 'heading', 'status' => null, 'tone' => 'info', 'preheader' => null])
@php
    use App\Models\StoreSetting;

    $store    = StoreSetting::get('store_name') ?: 'Jaya PC Jakarta';
    $address  = StoreSetting::get('store_address');
    $email    = StoreSetting::get('store_email');
    $wa       = preg_replace('/\D/', '', (string) StoreSetting::get('whatsapp_number'));
    $phone    = StoreSetting::get('store_phone');
    $logoPath = \App\Models\Appearance::latest()->value('logo_app');

    // Warna status mengikuti token semantik DESIGN.md, digelapkan agar lolos kontras AA di atas putih.
    $toneColor = [
        'success' => '#15803D',
        'danger'  => '#B91C1C',
        'warning' => '#B45309',
        'info'    => '#1E3A8A',
        'neutral' => '#475569',
    ][$tone] ?? '#1E3A8A';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>{{ $title }}</title>
    <style>
        @media (max-width: 600px) {
            .px { padding-left: 20px !important; padding-right: 20px !important; }
            .stack td { display: block !important; width: 100% !important; padding: 2px 0 !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#F1F5F9;font-family:Inter,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;color:#0F172A;-webkit-text-size-adjust:100%;">
@if($preheader)
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F1F5F9;">
    <tr>
        <td align="center" style="padding:32px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;">
                {{-- Header: logo toko, garis oranye mengambil warna aksen dari logo. --}}
                <tr>
                    <td class="px" style="padding:24px 40px;border-bottom:3px solid #F97316;">
                        <a href="{{ url('/') }}" style="text-decoration:none;color:#1E3A8A;">
                            @if($logoPath)
                                <img src="{{ asset('storage/' . $logoPath) }}" alt="" height="36" style="height:36px;width:auto;vertical-align:middle;border:0;margin-right:10px;">
                            @endif
                            <span style="font-size:18px;font-weight:700;color:#1E3A8A;vertical-align:middle;">{{ $store }}</span>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td class="px" style="padding:32px 40px 8px;">
                        @if($status)
                            <p style="margin:0 0 8px;font-size:13px;font-weight:600;color:{{ $toneColor }};">{{ $status }}</p>
                        @endif
                        <h1 style="margin:0;font-size:22px;line-height:1.35;font-weight:700;color:#0F172A;">{{-- Nomor pesanan seperti ORD-202609250001 jangan terpotong di tanda hubung. --}}{!! preg_replace('/\b([A-Z]{2,}-\d+)\b/', '<span style="white-space:nowrap;">$1</span>', e($heading)) !!}</h1>
                    </td>
                </tr>
                <tr>
                    <td class="px" style="padding:16px 40px 36px;font-size:15px;line-height:1.6;color:#334155;">
                        {{ $slot }}
                    </td>
                </tr>
                <tr>
                    <td class="px" style="padding:20px 40px;background:#F8FAFC;border-top:1px solid #E2E8F0;border-radius:0 0 12px 12px;font-size:13px;line-height:1.6;color:#475569;">
                        <p style="margin:0 0 4px;font-weight:600;color:#0F172A;">{{ $store }}</p>
                        @if($address)<p style="margin:0;">{{ $address }}</p>@endif
                        @if($wa || $email)
                        <p style="margin:8px 0 0;">
                            Butuh bantuan?
                            @if($wa)<a href="https://wa.me/{{ $wa }}" style="color:#1E3A8A;font-weight:600;">WhatsApp {{ $phone ?: $wa }}</a>@endif
                            @if($wa && $email) atau @endif
                            @if($email)<a href="mailto:{{ $email }}" style="color:#1E3A8A;font-weight:600;">{{ $email }}</a>@endif
                        </p>
                        @endif
                        <p style="margin:8px 0 0;">Email ini dikirim otomatis. Balasan ke alamat ini tidak kami pantau.</p>
                    </td>
                </tr>
            </table>
            <p style="margin:16px 0 0;font-size:12px;color:#475569;">&copy; {{ date('Y') }} {{ $store }}</p>
        </td>
    </tr>
</table>
</body>
</html>
