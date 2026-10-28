<x-email.layout
    title="Pesanan {{ $order->order_number }} dikirim"
    status="Dalam pengiriman"
    tone="info"
    heading="Pesanan {{ $order->order_number }} sudah dikirim"
    preheader="{{ $order->tracking_number ? 'Resi ' . $order->courier . ': ' . $order->tracking_number : 'Paketmu sedang menuju alamat tujuan.' }}">

    <p style="margin:0 0 12px;">Halo {{ $order->user?->name ?? $order->receiver_name }},</p>
    <p style="margin:0;">Paketmu sudah diserahkan ke kurir dan sedang menuju alamat tujuan.</p>

    @if($order->tracking_number)
        <x-email.code
            label="Nomor resi {{ $order->courier }} {{ $order->courier_service }}"
            :value="$order->tracking_number"
            :hint="$order->estimated_days ? 'Estimasi tiba ' . $order->estimated_days : null" />
    @endif

    <x-email.panel title="Dikirim ke">
        <x-email.row label="Penerima">{{ $order->receiver_name }}</x-email.row>
        <x-email.row label="Telepon">{{ $order->receiver_phone }}</x-email.row>
        <x-email.row label="Alamat">{{ $order->receiver_address }}</x-email.row>
    </x-email.panel>

    <div style="margin-top:4px;"><x-email.button :href="url('/order/' . $order->order_number)">Lacak pesanan</x-email.button></div>
</x-email.layout>
