<x-email.layout
    title="Verifikasi email"
    heading="Konfirmasi alamat email kamu"
    preheader="Satu klik untuk mengaktifkan akunmu. Link berlaku 60 menit.">

    <p style="margin:0 0 12px;">Halo {{ $user->name }},</p>
    <p style="margin:0 0 24px;">Terima kasih sudah mendaftar. Tekan tombol di bawah untuk memastikan email ini milikmu. Setelah itu akunmu bisa dipakai untuk checkout dan melacak pesanan.</p>

    <x-email.button :href="$verificationUrl">Verifikasi email</x-email.button>

    <p style="margin:24px 0 0;font-size:14px;color:#475569;">Link berlaku 60 menit. Kalau tombol tidak bisa ditekan, salin link ini ke browser:</p>
    <p style="margin:4px 0 0;font-size:13px;word-break:break-all;"><a href="{{ $verificationUrl }}" style="color:#1E3A8A;">{{ $verificationUrl }}</a></p>
    <p style="margin:20px 0 0;font-size:14px;color:#475569;">Tidak merasa mendaftar? Abaikan email ini, akun tidak akan aktif.</p>
</x-email.layout>
