<x-email.layout
    title="Pesanan {{ $order->order_number }} selesai"
    status="Selesai"
    tone="success"
    heading="Pesanan {{ $order->order_number }} selesai"
    preheader="Terima kasih sudah belanja. Ceritakan pengalamanmu dengan produknya.">

    <p style="margin:0 0 12px;">Halo {{ $order->user?->name ?? $order->receiver_name }},</p>
    <p style="margin:0;">Terima kasih sudah belanja di {{ \App\Models\StoreSetting::get('store_name') ?: 'Jaya PC Jakarta' }}. Pesananmu kami tandai selesai.</p>

    <x-email.panel title="Ringkasan">
        <x-email.row label="No. pesanan" strong>{{ $order->order_number }}</x-email.row>
        <x-email.row label="Total belanja">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</x-email.row>
    </x-email.panel>

    <p style="margin:0 0 20px;">Sudah sempat mencoba produknya? Ulasanmu membantu pembeli lain memilih komponen yang pas.</p>
    <x-email.button :href="$reviewUrl">Tulis ulasan</x-email.button>
    <x-email.button :href="url('/shop')" variant="secondary">Belanja lagi</x-email.button>

    <p style="margin:20px 0 0;font-size:14px;color:#475569;">Ada kendala dengan produk? Hubungi kami lewat kontak di bawah, sertakan nomor pesanan.</p>
</x-email.layout>
