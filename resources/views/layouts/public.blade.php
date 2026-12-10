<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Dapoer Malika Banyuwangi' }}</title>
    <meta name="description" content="{{ $description ?? 'Katalog Dapoer Malika Banyuwangi. Jelajahi katalog produk dan informasi pemesanan melalui WhatsApp.' }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">

    {{-- Open Graph --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Dapoer Malika Banyuwangi">
    <meta property="og:title" content="{{ $title ?? 'Dapoer Malika Banyuwangi' }}">
    <meta property="og:description" content="{{ $description ?? 'Katalog Dapoer Malika Banyuwangi. Jelajahi katalog produk dan informasi pemesanan melalui WhatsApp.' }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">

    @stack('head')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-kertas font-sans text-tinta antialiased selection:bg-sambal/15 selection:text-tinta overflow-x-clip">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-xl focus:bg-tinta focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white">
        Langsung ke konten utama
    </a>

    <x-public.header />

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <x-public.footer />

    <x-ui.confirm-modal />
</body>
</html>
