<x-email.layout
    title="Lamaran baru"
    status="Lamaran baru"
    heading="{{ $application->name }} melamar posisi {{ $application->posting->title }}"
    preheader="Dikirim {{ $application->created_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB. CV tersimpan di panel admin.">

    <x-email.panel title="Data pelamar">
        <x-email.row label="Nama" strong>{{ $application->name }}</x-email.row>
        <x-email.row label="Email"><a href="mailto:{{ $application->email }}" style="color:#1E3A8A;">{{ $application->email }}</a></x-email.row>
        <x-email.row label="Telepon">{{ $application->phone }}</x-email.row>
        @if($application->portfolio_url)
            <x-email.row label="Portofolio"><a href="{{ $application->portfolio_url }}" style="color:#1E3A8A;word-break:break-all;">{{ $application->portfolio_url }}</a></x-email.row>
        @endif
        <x-email.row label="Dikirim">{{ $application->created_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB</x-email.row>
    </x-email.panel>

    @if($application->cover_letter)
        <p style="margin:0 0 6px;font-size:14px;font-weight:700;color:#0F172A;">Surat lamaran</p>
        <p style="margin:0 0 20px;font-size:14px;white-space:pre-wrap;">{{ $application->cover_letter }}</p>
    @endif

    <p style="margin:0 0 20px;">CV tersimpan di panel admin. Login untuk mengunduhnya dan mengubah status lamaran.</p>
    <x-email.button :href="url('/careers/job-applications')">Buka lamaran</x-email.button>
</x-email.layout>
