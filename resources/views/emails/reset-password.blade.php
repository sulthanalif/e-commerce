<x-email.layout
    title="Atur ulang password"
    heading="Atur ulang password akunmu"
    preheader="Link berlaku {{ $count }} menit. Abaikan kalau kamu tidak memintanya.">

    <p style="margin:0 0 12px;">Halo {{ $user->name }},</p>
    <p style="margin:0 0 24px;">Ada permintaan untuk mengganti password akunmu. Tekan tombol di bawah untuk membuat password baru.</p>

    <x-email.button :href="$resetUrl">Buat password baru</x-email.button>

    <p style="margin:24px 0 0;font-size:14px;color:#475569;">Link berlaku {{ $count }} menit. Kalau tombol tidak bisa ditekan, salin link ini ke browser:</p>
    <p style="margin:4px 0 0;font-size:13px;word-break:break-all;"><a href="{{ $resetUrl }}" style="color:#1E3A8A;">{{ $resetUrl }}</a></p>

    <x-email.panel>
        <tr><td style="color:#0F172A;">Tidak meminta ganti password? Abaikan email ini. Password lamamu tetap berlaku dan tidak ada yang berubah.</td></tr>
    </x-email.panel>
</x-email.layout>
