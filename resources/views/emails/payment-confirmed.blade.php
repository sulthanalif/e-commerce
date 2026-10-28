<x-email.layout
    title="Pembayaran {{ $order->order_number }} diterima"
    status="Pembayaran diterima"
    tone="success"
    heading="Pembayaran untuk {{ $order->order_number }} sudah masuk"
    preheader="Pesananmu sekarang masuk antrean pengemasan.">

    <p style="margin:0 0 12px;">Halo {{ $order->user?->name ?? $order->receiver_name }},</p>
    <p style="margin:0;">Pembayaranmu sudah kami cek dan terima. Pesanan sekarang masuk antrean pengemasan. Invoice terlampir di email ini.</p>

    <x-email.panel title="Detail pesanan">
        <x-email.row label="No. pesanan" strong>{{ $order->order_number }}</x-email.row>
        <x-email.row label="Total dibayar" strong>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</x-email.row>
        @if($order->courier)
            <x-email.row label="Kurir">{{ $order->courier }} {{ $order->courier_service }}</x-email.row>
        @endif
    </x-email.panel>

    <p style="margin:0 0 20px;">Nomor resi kami kirim lewat email begitu paket diserahkan ke kurir.</p>
    <x-email.button :href="url('/order/' . $order->order_number)">Cek status pesanan</x-email.button>
</x-email.layout>
