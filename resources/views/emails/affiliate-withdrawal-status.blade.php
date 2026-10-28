@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    [$status, $tone, $heading, $intro] = match ($withdrawal->status) {
        'approved' => ['Disetujui', 'success', 'Penarikan ' . $rp($withdrawal->amount) . ' disetujui', 'Permintaan penarikan kamu disetujui. Transfer ke rekening di bawah sedang kami proses.'],
        'rejected' => ['Ditolak', 'danger', 'Penarikan ' . $rp($withdrawal->amount) . ' ditolak', 'Permintaan penarikan kamu belum bisa kami proses. Cek catatan admin di bawah, lalu ajukan lagi setelah diperbaiki. Saldo kamu tidak berkurang.'],
        'paid'     => ['Sudah ditransfer', 'success', $rp($withdrawal->amount) . ' sudah kami transfer', 'Dana sudah kami kirim ke rekening di bawah. Biasanya masuk dalam 1 sampai 2 hari kerja, tergantung bank.'],
        default    => ['Diperbarui', 'neutral', 'Status penarikan dana diperbarui', 'Ada perubahan status pada permintaan penarikan kamu.'],
    };
@endphp
<x-email.layout :title="'Penarikan dana ' . strtolower($status)" :status="$status" :tone="$tone" :heading="$heading">
    <p style="margin:0 0 12px;">Halo {{ $user->name }},</p>
    <p style="margin:0;">{{ $intro }}</p>

    <x-email.panel title="Detail penarikan">
        <x-email.row label="Jumlah" strong>{{ $rp($withdrawal->amount) }}</x-email.row>
        <x-email.row label="Bank">{{ $withdrawal->bank_name }}</x-email.row>
        <x-email.row label="No. rekening">{{ $withdrawal->bank_account_number }}</x-email.row>
        <x-email.row label="Atas nama">{{ $withdrawal->bank_account_name }}</x-email.row>
        @if($withdrawal->admin_note)
            <x-email.row label="Catatan admin">{{ $withdrawal->admin_note }}</x-email.row>
        @endif
    </x-email.panel>

    <x-email.button :href="url('/affiliate-dashboard/withdrawals')">Lihat riwayat penarikan</x-email.button>
</x-email.layout>
