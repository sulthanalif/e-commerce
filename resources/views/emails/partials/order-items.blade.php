@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;font-size:14px;line-height:1.5;border-collapse:collapse;">
    <tr>
        <td style="padding:0 0 8px;font-weight:700;color:#0F172A;border-bottom:1px solid #E2E8F0;">Produk</td>
        <td align="right" style="padding:0 0 8px;font-weight:700;color:#0F172A;border-bottom:1px solid #E2E8F0;">Harga</td>
    </tr>
    @foreach($order->items as $item)
    <tr>
        <td style="padding:10px 12px 10px 0;border-bottom:1px solid #E2E8F0;">
            {{ $item->product_name }}
            <br><span style="font-size:13px;color:#475569;">{{ $item->quantity }} x {{ $rp($item->price_at_purchase) }}@if($item->sku_code) · {{ $item->sku_code }}@endif</span>
        </td>
        <td align="right" valign="top" style="padding:10px 0;border-bottom:1px solid #E2E8F0;white-space:nowrap;">{{ $rp($item->price_at_purchase * $item->quantity) }}</td>
    </tr>
    @endforeach
    @if($showTotals ?? false)
    <tr>
        <td style="padding:10px 0 2px;color:#475569;">Subtotal produk</td>
        <td align="right" style="padding:10px 0 2px;color:#475569;white-space:nowrap;">{{ $rp($order->total_product_price) }}</td>
    </tr>
    @if($order->voucher_discount > 0)
    <tr>
        <td style="padding:2px 0;color:#15803D;">Diskon voucher {{ $order->voucher_code }}</td>
        <td align="right" style="padding:2px 0;color:#15803D;white-space:nowrap;">-{{ $rp($order->voucher_discount) }}</td>
    </tr>
    @endif
    <tr>
        <td style="padding:2px 0;color:#475569;">Ongkos kirim @if($order->shipping_voucher_code && $order->shipping_cost == 0)(voucher {{ $order->shipping_voucher_code }})@endif</td>
        <td align="right" style="padding:2px 0;color:#475569;white-space:nowrap;">{{ $order->shipping_cost > 0 ? $rp($order->shipping_cost) : 'Gratis' }}</td>
    </tr>
    @endif
    <tr>
        <td style="padding:12px 0 0;font-size:16px;font-weight:700;color:#0F172A;">Total</td>
        <td align="right" style="padding:12px 0 0;font-size:16px;font-weight:700;color:#0F172A;white-space:nowrap;">{{ $rp($order->grand_total) }}</td>
    </tr>
</table>
