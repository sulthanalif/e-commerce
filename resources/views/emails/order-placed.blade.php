@php
    $rp          = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $isMidtrans  = str_starts_with(strtolower($order->payment_method ?? ''), 'midtrans');
    $details     = $order->midtrans_payment_details ?? [];
    $snapUrl     = $order->midtrans_snap_token
        ? (config('midtrans.is_production', false) ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com') . '/snap/v2/vtweb/' . $order->midtrans_snap_token
        : null;
    $bankLabels   = ['bca' => 'BCA', 'bni' => 'BNI', 'bri' => 'BRI', 'cimb' => 'CIMB Niaga', 'permata' => 'Permata', 'mandiri' => 'Mandiri'];
    $bankAccounts = json_decode(\App\Models\StoreSetting::get('bank_accounts', '[]'), true) ?? [];
@endphp
<x-email.layout
    title="Pesanan {{ $order->order_number }}"
    status="Menunggu pembayaran"
    tone="warning"
    heading="Selesaikan pembayaran untuk pesanan {{ $order->order_number }}"
    preheader="Total {{ $rp($order->grand_total) }}. Pesanan diproses setelah pembayaran masuk.">

    <p style="margin:0 0 12px;">Halo {{ $order->user?->name ?? $order->receiver_name }},</p>
    <p style="margin:0;">Pesananmu sudah kami terima. Kami mulai menyiapkannya setelah pembayaran masuk.</p>

    <x-email.panel title="Detail pesanan">
        <x-email.row label="No. pesanan" strong>{{ $order->order_number }}</x-email.row>
        <x-email.row label="Tanggal">{{ $order->created_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB</x-email.row>
        <x-email.row label="Pembayaran">{{ $order->payment_method }}</x-email.row>
        @if($order->courier)
            <x-email.row label="Kurir">{{ $order->courier }} {{ $order->courier_service }}@if($order->estimated_days), estimasi {{ $order->estimated_days }}@endif</x-email.row>
        @endif
    </x-email.panel>

    @include('emails.partials.order-items', ['showTotals' => true])

    @if($isMidtrans)
        @if(!empty($details['va_number']))
            <x-email.code
                label="{{ $bankLabels[$details['bank'] ?? ''] ?? strtoupper($details['bank'] ?? '') }} Virtual Account"
                :value="$details['va_number']"
                hint="Transfer tepat {{ $rp($order->grand_total) }} lewat ATM atau m-banking." />
        @elseif(!empty($details['bill_key']))
            <x-email.panel title="Mandiri Bill Payment">
                <x-email.row label="Kode perusahaan" strong>{{ $details['biller_key'] ?? '-' }}</x-email.row>
                <x-email.row label="Kode bayar" strong>{{ $details['bill_key'] }}</x-email.row>
            </x-email.panel>
        @elseif(!empty($details['payment_code']))
            <x-email.code
                label="Kode bayar {{ $details['store'] ?? 'minimarket' }}"
                :value="$details['payment_code']"
                hint="Tunjukkan kode ini ke kasir {{ $details['store'] ?? 'minimarket' }}." />
        @elseif(!empty($details['qr_direct_url']) || in_array($details['type'] ?? '', ['qris', 'gopay', 'shopeepay']))
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;border:1px solid #CBD5E1;border-radius:8px;">
                <tr><td align="center" style="padding:18px 16px;">
                    <p style="margin:0 0 10px;font-size:14px;font-weight:700;">Bayar dengan {{ strtoupper($details['type'] ?? 'QRIS') }}</p>
                    @if(!empty($details['qr_direct_url']))
                        <img src="{{ $details['qr_direct_url'] }}" alt="Kode QR pembayaran" width="180" height="180" style="display:block;border:0;">
                        <p style="margin:10px 0 0;font-size:13px;color:#475569;">Pindai dengan aplikasi e-wallet atau m-banking yang mendukung QRIS.</p>
                    @endif
                    @if(!empty($details['deeplink_url']))
                        <div style="margin-top:12px;"><x-email.button :href="$details['deeplink_url']">Buka aplikasi pembayaran</x-email.button></div>
                    @endif
                </td></tr>
            </table>
        @endif
    @elseif(count($bankAccounts) > 0)
        <x-email.panel title="Transfer ke salah satu rekening ini">
            @foreach($bankAccounts as $bank)
                <x-email.row :label="$bank['bank']"><strong style="font-size:16px;color:#1E3A8A;letter-spacing:1px;">{{ $bank['account_number'] }}</strong><br><span style="color:#475569;">a.n. {{ $bank['account_name'] }}</span></x-email.row>
            @endforeach
        </x-email.panel>
        <p style="margin:0 0 4px;">Transfer tepat {{ $rp($order->grand_total) }}, lalu unggah bukti transfer di halaman pesanan.</p>
    @endif

    <div style="margin-top:24px;">
        @if($isMidtrans && $snapUrl && empty($details['va_number']) && empty($details['payment_code']) && empty($details['bill_key']))
            <x-email.button :href="$snapUrl">Bayar {{ $rp($order->grand_total) }}</x-email.button>
        @elseif($isMidtrans)
            <x-email.button :href="url('/order/' . $order->order_number)">Lihat pesanan</x-email.button>
        @else
            <x-email.button :href="url('/order/' . $order->order_number)">Unggah bukti transfer</x-email.button>
        @endif
    </div>
</x-email.layout>
