<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        @php
            // Ambil data Appearance sekali saja biar efisien
            $appearanceData = \App\Models\Appearance::latest()->first();
            
            // Logika Name
            $appName = $appearanceData?->name_app ?? config('app.name', 'Laravel');
            
            // Logika Icon (PENTING: Gunakan Storage::url agar path 'public/icons/...' bisa dibaca browser)
            $iconPath = $appearanceData?->icon_app;
            $appIcon = $iconPath ? \Illuminate\Support\Facades\Storage::url($iconPath) : '/favicon.ico';
        @endphp

        <title inertia>{{  $appName }}</title>

        <script>
            window.APP_NAME = "{{ $appName }}";
        </script>
        <link rel="icon" href="{{ $appIcon }}" sizes="any">
        <link rel="icon" href="{{ $appIcon }}"> 
        <link rel="apple-touch-icon" href="{{ $appIcon }}">

        @php
            $frontendAuthPages = ['auth/ForgotPassword', 'auth/ResetPassword', 'auth/VerifyEmail'];
            $isFrontend = isset($page['component']) && (
                str_starts_with($page['component'], 'frontend/') ||
                in_array($page['component'], $frontendAuthPages)
            );
        @endphp

        {{-- Pakai Google Fonts (Inter) untuk semuanya --}}
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

        @if($isFrontend)
            {{-- Bootstrap & Font Awesome --}}
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
            {{-- Frontend base CSS --}}
            <link rel="stylesheet" href="/fe/assets/css/variables.css?v=10">
            <link rel="stylesheet" href="/fe/assets/css/base.css?v=10">
            <link rel="stylesheet" href="/fe/assets/css/components.css?v=11">
            <link rel="stylesheet" href="/fe/assets/css/layout.css?v=10">
            <link rel="stylesheet" href="/fe/assets/css/responsive/desktop.css?v=10">
            <link rel="stylesheet" href="/fe/assets/css/responsive/tablet.css?v=10">
            <link rel="stylesheet" href="/fe/assets/css/responsive/mobile.css?v=10">
            {{-- Frontend page CSS --}}
            <link rel="stylesheet" href="/fe/assets/css/pages/home.css">
            <link rel="stylesheet" href="/fe/assets/css/pages/shop.css">
            <link rel="stylesheet" href="/fe/assets/css/pages/blog.css">
            <link rel="stylesheet" href="/fe/assets/css/pages/cart.css">
            <link rel="stylesheet" href="/fe/assets/css/pages/about.css">
            <link rel="stylesheet" href="/fe/assets/css/pages/pc-builder.css?v=2">
            <link rel="stylesheet" href="/fe/assets/css/pages/portfolio.css?v=3">
            <link rel="stylesheet" href="/fe/assets/css/product.css">
        @endif

        @routes

        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>