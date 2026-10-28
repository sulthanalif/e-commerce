@props(['title' => null])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;">
    <tr>
        <td style="padding:16px 20px;">
            @if($title)
                <p style="margin:0 0 8px;font-size:14px;font-weight:700;color:#0F172A;">{{ $title }}</p>
            @endif
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.5;">
                {{ $slot }}
            </table>
        </td>
    </tr>
</table>
