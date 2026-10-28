@php
    [$status, $tone, $heading, $intro] = match ($event) {
        'approved' => ['Disetujui', 'success', 'Clip kamu disetujui', 'Clip kamu lolos verifikasi. Pembayaran diproses setelah admin menyelesaikan pengecekan akhir.'],
        'rejected' => ['Ditolak', 'danger', 'Clip kamu belum bisa disetujui', 'Cek catatan admin di bawah. Setelah diperbaiki, kamu bisa mengirim ulang clip ini.'],
        'paid'     => ['Sudah dibayar', 'success', 'Pembayaran clip sudah dikirim', 'Pembayaran untuk clip ini sudah kami proses. Terima kasih sudah ikut program clipper.'],
        'flagged'  => ['Perlu ditinjau', 'warning', 'Clip kamu sedang ditinjau ulang', 'Admin menandai clip ini untuk dicek ulang. Baca catatan di bawah, dan hubungi kami kalau ada yang perlu dijelaskan.'],
        default    => ['Diperbarui', 'neutral', 'Status clip diperbarui', 'Ada perubahan status pada clip kamu.'],
    };
@endphp
<x-email.layout :title="'Clip ' . strtolower($status)" :status="$status" :tone="$tone" :heading="$heading">
    <p style="margin:0 0 12px;">Halo {{ $user->name }},</p>
    <p style="margin:0;">{{ $intro }}</p>

    <x-email.panel title="Detail clip">
        <x-email.row label="Judul" strong>{{ $submission->title }}</x-email.row>
        <x-email.row label="Platform">{{ ucfirst($submission->platform) }}</x-email.row>
        @if(in_array($event, ['approved', 'paid']))
            <x-email.row label="Views">{{ number_format($submission->view_count, 0, ',', '.') }}</x-email.row>
            <x-email.row label="Pembayaran" strong>Rp {{ number_format($submission->payment_amount, 0, ',', '.') }}</x-email.row>
        @endif
        @if($submission->admin_notes)
            <x-email.row label="Catatan admin">{{ $submission->admin_notes }}</x-email.row>
        @endif
    </x-email.panel>

    <x-email.button :href="url('/affiliate-dashboard/clipper')">Lihat clip saya</x-email.button>
</x-email.layout>
