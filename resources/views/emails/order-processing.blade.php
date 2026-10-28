<x-email.layout
    title="Pesanan {{ $order->order_number }} dikemas"
    status="Sedang dikemas"
    tone="info"
    heading="Pesanan {{ $order->order_number }} sedang kami kemas"
    preheader="Nomor resi menyusul setelah paket diserahkan ke kurir.">

    <p style="margin:0 0 12px;">Halo {{ $order->user?->name ?? $order->receiver_name }},</p>
    <p style="margin:0;">Tim gudang sedang mengecek dan mengemas produkmu. Setelah paket diserahkan ke kurir {{ $order->courier ?? 'pengiriman' }}, kamu akan menerima email berisi nomor resi.</p>

    <x-email.panel title="Detail pesanan">
        <x-email.row label="No. pesanan" strong>{{ $order->order_number }}</x-email.row>
        <x-email.row label="Total">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</x-email.row>
        @if($order->courier)
            <x-email.row label="Kurir">{{ $order->courier }} {{ $order->courier_service }}</x-email.row>
        @endif
    </x-email.panel>

    <x-email.button :href="url('/order/' . $order->order_number)">Cek status pesanan</x-email.button>
</x-email.layout>
