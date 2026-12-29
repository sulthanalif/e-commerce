<x-email.layout
    title="Pesan baru"
    status="Pesan baru"
    heading="{{ $contact['name'] }} mengirim pesan lewat halaman Kontak"
    preheader="Balas email ini untuk menjawab langsung ke pengirim.">

    <x-email.panel title="Data pengirim">
        <x-email.row label="Nama" strong>{{ $contact['name'] }}</x-email.row>
        <x-email.row label="WhatsApp">{{ $contact['phone'] }}</x-email.row>
        <x-email.row label="Email"><a href="mailto:{{ $contact['email'] }}" style="color:#1E3A8A;">{{ $contact['email'] }}</a></x-email.row>
        @if(! empty($contact['topic']))
            <x-email.row label="Topik">{{ $contact['topic'] }}</x-email.row>
        @endif
        @if(! empty($contact['subject']))
            <x-email.row label="Subjek">{{ $contact['subject'] }}</x-email.row>
        @endif
    </x-email.panel>

    <p style="margin:0 0 6px;font-size:14px;font-weight:700;color:#0F172A;">Pesan</p>
    <p style="margin:0 0 20px;font-size:14px;white-space:pre-wrap;">{{ $contact['message'] }}</p>
</x-email.layout>
