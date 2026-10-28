@php $active = $status === 'active'; @endphp
<x-email.layout
    :title="$active ? 'Akun affiliate aktif' : 'Akun affiliate ditangguhkan'"
    :status="$active ? 'Disetujui' : 'Ditangguhkan'"
    :tone="$active ? 'success' : 'danger'"
    :heading="$active ? 'Akun affiliate kamu sudah aktif' : 'Akun affiliate kamu ditangguhkan'">

    <p style="margin:0 0 12px;">Halo {{ $user->name }},</p>
    @if($active)
        <p style="margin:0;">Pendaftaran affiliate kamu disetujui. Mulai sekarang, setiap pembelian lewat link referral kamu menghasilkan komisi.</p>
        <x-email.panel title="Cara mulai">
            <tr><td style="color:#0F172A;">1. Buka Dashboard Affiliate.<br>2. Salin link referral kamu.<br>3. Bagikan ke teman, grup, atau media sosial.</td></tr>
        </x-email.panel>
        <x-email.button :href="url('/affiliate-dashboard')">Buka Dashboard Affiliate</x-email.button>
    @else
        <p style="margin:0 0 24px;">Untuk sementara kamu tidak bisa mengakses Dashboard Affiliate. Kalau menurutmu ini keliru, hubungi kami dan sebutkan email akunmu.</p>
        <x-email.button :href="url('/contact')">Hubungi kami</x-email.button>
    @endif
</x-email.layout>
