@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
<x-email.layout
    title="Komisi disetujui"
    status="Komisi disetujui"
    tone="success"
    heading="Komisi {{ $rp($commission->commission_amount) }} masuk ke saldo kamu"
    preheader="Saldo bisa kamu tarik kapan saja dari Dashboard Affiliate.">

    <p style="margin:0 0 12px;">Halo {{ $user->name }},</p>
    <p style="margin:0;">Komisi dari pesanan yang datang lewat link referral kamu sudah disetujui dan masuk ke saldo tersedia. Kamu bisa mengajukan penarikan kapan saja.</p>

    <x-email.panel title="Detail komisi">
        <x-email.row label="No. pesanan">{{ $commission->order?->order_number ?? '-' }}</x-email.row>
        <x-email.row label="Nilai pesanan">{{ $rp($commission->order_total) }}</x-email.row>
        <x-email.row label="Rate komisi">{{ $commission->commission_rate }}%</x-email.row>
        <x-email.row label="Komisi kamu" strong>{{ $rp($commission->commission_amount) }}</x-email.row>
    </x-email.panel>

    <x-email.button :href="url('/affiliate-dashboard')">Lihat saldo</x-email.button>
</x-email.layout>
