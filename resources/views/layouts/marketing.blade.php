<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tak Kasirin — Sistem POS & HPP Khusus Coffee Shop')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        .font-serif-editorial { font-family: 'Instrument Serif', Georgia, serif; }
    </style>
</head>
<body class="bg-[#F7F7F5] text-[#141A18] antialiased selection:bg-[#102F15] selection:text-[#D8CBB7]">
    @yield('content')
    {{ $slot ?? '' }}
    @livewireScripts
</body>
</html>
