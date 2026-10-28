@php
    $isAccepted = $application->status === 'accepted';
    $isRejected = $application->status === 'rejected';
    $title      = $application->posting->title;

    [$status, $tone, $heading] = $isAccepted
        ? ['Diterima', 'success', "Lamaran Anda untuk posisi {$title} diterima"]
        : ($isRejected
            ? ['Tidak lolos seleksi', 'neutral', "Hasil seleksi posisi {$title}"]
            : ['Sedang ditinjau', 'warning', "Lamaran Anda untuk posisi {$title} sedang ditinjau"]);
@endphp
<x-email.layout title="Status lamaran" :status="$status" :tone="$tone" :heading="$heading">
    <p style="margin:0 0 12px;">Halo {{ $application->name }},</p>
    @if($isAccepted)
        <p style="margin:0;">Terima kasih sudah melamar. Kami senang melanjutkan proses bersama Anda. Detail langkah berikutnya ada di bawah.</p>
    @elseif($isRejected)
        <p style="margin:0;">Terima kasih sudah meluangkan waktu melamar. Setelah meninjau semua berkas, kami memutuskan untuk melanjutkan dengan kandidat lain untuk posisi ini. Lowongan baru kami umumkan di halaman karier, dan Anda tetap bisa melamar lagi.</p>
    @else
        <p style="margin:0;">Lamaran Anda sudah kami terima dan sedang ditinjau tim HRD. Kami akan menghubungi Anda lewat email atau telepon setelah ada keputusan.</p>
    @endif

    @if($isAccepted && ($application->interview_at || $application->interview_location || $application->interview_notes))
        <x-email.panel title="Jadwal wawancara">
            @if($application->interview_at)
                <x-email.row label="Waktu" strong>{{ $application->interview_at->locale('id')->translatedFormat('l, d F Y') }}, pukul {{ $application->interview_at->format('H:i') }} WIB</x-email.row>
            @endif
            @if($application->interview_location)
                <x-email.row label="Tempat">
                    @if(str_starts_with($application->interview_location, 'http'))
                        <a href="{{ $application->interview_location }}" style="color:#1E3A8A;word-break:break-all;">{{ $application->interview_location }}</a>
                    @else
                        {{ $application->interview_location }}
                    @endif
                </x-email.row>
            @endif
            @if($application->interview_notes)
                <x-email.row label="Keterangan"><span style="white-space:pre-wrap;">{{ $application->interview_notes }}</span></x-email.row>
            @endif
        </x-email.panel>
    @elseif($isAccepted)
        <p style="margin:16px 0 0;">Tim HRD akan menghubungi Anda lewat email atau telepon yang terdaftar untuk mengatur jadwal.</p>
    @endif

    <x-email.panel title="Detail lamaran">
        <x-email.row label="Posisi">{{ $title }}</x-email.row>
        <x-email.row label="Nama">{{ $application->name }}</x-email.row>
        <x-email.row label="Diperbarui">{{ $application->updated_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB</x-email.row>
        @if($application->admin_notes)
            <x-email.row label="Catatan HRD"><span style="white-space:pre-wrap;">{{ $application->admin_notes }}</span></x-email.row>
        @endif
    </x-email.panel>

    @if($isRejected)
        <x-email.button :href="url('/careers')" variant="secondary">Lihat lowongan lain</x-email.button>
    @endif
</x-email.layout>
