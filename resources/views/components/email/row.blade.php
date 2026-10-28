@props(['label', 'strong' => false])
<tr class="stack">
    <td valign="top" style="padding:5px 12px 5px 0;width:38%;color:#475569;">{{ $label }}</td>
    <td valign="top" style="padding:5px 0;color:#0F172A;{{ $strong ? 'font-weight:700;' : '' }}word-break:break-word;">{{ $slot }}</td>
</tr>
