<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? (current_tenant()?->name . ' — Tak Kasirin POS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-stone-100 text-stone-900 antialiased min-h-screen">
    <nav class="bg-white border-b border-stone-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6 overflow-x-auto">
                <a href="{{ route('app.dashboard') }}" class="font-bold text-stone-900 shrink-0">
                    {{ current_tenant()?->name ?? 'Tak Kasirin POS' }}
                </a>
                <div class="flex items-center gap-1 text-sm font-medium">
                    <a href="{{ route('app.pos') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('app.pos') ? 'bg-amber-100 text-amber-800' : 'text-stone-600 hover:bg-stone-100' }}">POS</a>
                    <a href="{{ route('app.shifts') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('app.shifts') ? 'bg-amber-100 text-amber-800' : 'text-stone-600 hover:bg-stone-100' }}">Shift</a>
                    <a href="{{ route('app.catalog') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('app.catalog') ? 'bg-amber-100 text-amber-800' : 'text-stone-600 hover:bg-stone-100' }}">Menu</a>
                    <a href="{{ route('app.inventory') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('app.inventory') ? 'bg-amber-100 text-amber-800' : 'text-stone-600 hover:bg-stone-100' }}">Inventory &amp; HPP</a>
                    <a href="{{ route('app.customers') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('app.customers') ? 'bg-amber-100 text-amber-800' : 'text-stone-600 hover:bg-stone-100' }}">Pelanggan</a>
                    <a href="{{ route('app.settings') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('app.settings') ? 'bg-amber-100 text-amber-800' : 'text-stone-600 hover:bg-stone-100' }}">Pengaturan</a>
                </div>
            </div>
            <div class="flex items-center gap-3 text-sm shrink-0">
                <span class="hidden sm:inline text-stone-500">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-stone-200 hover:bg-stone-300 text-stone-800 transition">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
