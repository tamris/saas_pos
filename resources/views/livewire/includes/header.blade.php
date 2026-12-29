<header class="sticky top-0 z-30 flex items-center justify-between h-14 px-4 sm:px-6 bg-[#F7F7F5]/90 dark:bg-[#0D1110]/90 backdrop-blur-md border-b border-stone-200/80 dark:border-white/10 transition-colors duration-200">
    {{-- Left: Sidebar Toggle + Page Title --}}
    <div class="flex items-center gap-3 min-w-0">
        <button @click.stop="toggleSidebar()"
                type="button"
                class="text-stone-500 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-100 p-1.5 rounded-lg hover:bg-stone-200/60 dark:hover:bg-white/10 transition-colors cursor-pointer flex items-center justify-center"
                title="Buka / Tutup Sidebar (Ctrl + B)"
                aria-label="Toggle Sidebar">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5a1.5 1.5 0 011.5 1.5v10.5a1.5 1.5 0 01-1.5 1.5H3.75a1.5 1.5 0 01-1.5-1.5V6.75a1.5 1.5 0 011.5-1.5zM9 5.25v13.5" />
            </svg>
        </button>

        <div class="min-w-0">
            <h1 class="text-sm sm:text-[15px] font-semibold text-stone-900 dark:text-stone-100 truncate leading-tight">{{ $title ?? 'Dashboard' }}</h1>
        </div>
    </div>

    {{-- Right: Plan Badge + Dark Mode Toggle --}}
    <div class="flex items-center gap-2">
        @if(current_tenant())
            <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-medium bg-[#EBF2EC] text-[#102F15] dark:bg-white/10 dark:text-[#D8CBB7]">
                {{ current_tenant()->plan?->name ?? 'Plan' }} • {{ strtoupper(current_tenant()->status) }}
            </span>
        @endif

        <button @click="toggleDark()"
                type="button"
                class="p-1.5 rounded-lg text-stone-500 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-100 hover:bg-stone-200/60 dark:hover:bg-white/10 transition-colors cursor-pointer"
                title="Ganti Tema Terang / Gelap"
                aria-label="Toggle Dark Mode">
            <svg x-show="!darkMode" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
            <svg x-show="darkMode" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
        </button>
    </div>
</header>
