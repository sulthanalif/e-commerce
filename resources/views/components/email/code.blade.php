@props(['label', 'value', 'hint' => null])
{{-- Kode yang harus disalin pembeli (VA, kode bayar, resi): besar dan berjarak agar mudah dibaca. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;border:1px solid #CBD5E1;border-radius:8px;">
    <tr>
        <td align="center" style="padding:18px 16px;">
            <p style="margin:0;font-size:13px;color:#475569;">{{ $label }}</p>
            <p style="margin:6px 0;font-size:22px;font-weight:700;letter-spacing:1px;color:#1E3A8A;font-family:'JetBrains Mono',Menlo,Consolas,monospace;word-break:break-all;">{{ $value }}</p>
            @if($hint)<p style="margin:0;font-size:13px;color:#475569;">{{ $hint }}</p>@endif
        </td>
    </tr>
</table>
