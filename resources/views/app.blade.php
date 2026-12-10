<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'dark') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = @json($appearance ?? 'dark');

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
                background-color: #f6f4f0;
            }

            html.dark {
                background-color: #121212;
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        {{-- Balises SEO présentes dès le HTML initial (lues par les robots et les aperçus de liens),
             puis tenues à jour par le composant React <Seo> pendant la navigation. --}}
        @php
            $seo = $page['props']['seo'] ?? [];
            $site = app(\App\Support\SiteSettings::class);
            $siteName = $site->get('site_name');
            $seoTitle = filled($seo['title'] ?? null) ? $seo['title'].' · '.$siteName : $siteName;
            $seoDescription = $seo['description'] ?? $site->get('description');
        @endphp
        <x-inertia::head>
            <title inertia>{{ $seoTitle }}</title>
            <meta inertia="description" name="description" content="{{ $seoDescription }}">
            <meta inertia="og:title" property="og:title" content="{{ $seoTitle }}">
            <meta inertia="og:description" property="og:description" content="{{ $seoDescription }}">
            <meta property="og:type" content="website">
            <meta property="og:locale" content="fr_FR">
            <meta property="og:site_name" content="{{ $siteName }}">
        </x-inertia::head>
        <link rel="canonical" href="{{ url()->current() }}">
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
