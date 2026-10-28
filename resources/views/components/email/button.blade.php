@props(['href', 'variant' => 'primary'])
@php $primary = $variant === 'primary'; @endphp
<table role="presentation" cellpadding="0" cellspacing="0" style="display:inline-table;margin:4px 8px 4px 0;">
    <tr>
        <td style="border-radius:8px;background:{{ $primary ? '#1E3A8A' : '#FFFFFF' }};border:1px solid #1E3A8A;">
            <a href="{{ $href }}" style="display:inline-block;padding:13px 24px;font-size:15px;font-weight:600;line-height:1.2;color:{{ $primary ? '#FFFFFF' : '#1E3A8A' }};text-decoration:none;">{{ $slot }}</a>
        </td>
    </tr>
</table>
