<x-email.layout
    title="Pesanan {{ $order->order_number }} dibatalkan"
    status="Dibatalkan"
    tone="danger"
    heading="Pesanan {{ $order->order_number }} dibatalkan"
    preheader="Kalau kamu sudah membayar, dana dikembalikan dalam 3 sampai 7 hari kerja.">

    <p style="margin:0 0 12px;">Halo {{ $order->user?->name ?? $order->receiver_name }},</p>
    <p style="margin:0;">Pesanan ini sudah dibatalkan. Kalau kamu tidak meminta pembatalan, segera hubungi kami lewat kontak di bawah.</p>

    <x-email.panel title="Detail pesanan">
        <x-email.row label="No. pesanan" strong>{{ $order->order_number }}</x-email.row>
        <x-email.row label="Tanggal pesan">{{ $order->created_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB</x-email.row>
    </x-email.panel>

    @include('emails.partials.order-items')

    <p style="margin:0 0 20px;">Kalau pembayaran sudah masuk, dana dikembalikan dalam <strong>3 sampai 7 hari kerja</strong>.</p>
    <x-email.button :href="url('/order/' . $order->order_number)">Lihat pesanan</x-email.button>
    <x-email.button :href="url('/shop')" variant="secondary">Belanja lagi</x-email.button>
</x-email.layout>
