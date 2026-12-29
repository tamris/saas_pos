@php
    $tenant = current_tenant();
    $setting = $tenant?->setting;
    $currentShopName = $setting?->shop_name ?? $tenant?->name ?? 'Tak Kasirin POS';
    $logoPath = !empty($setting?->shop_logo) ? asset('storage/' . $setting->shop_logo) : null;
    $initials = strtoupper(mb_substr($currentShopName, 0, 2));
    $role = auth()->user()->role;
    $isOwner = $role === 'owner';
    $isManagerOrOwner = in_array($role, ['owner', 'manager'], true);

    $linkBase = 'sidebar-link group flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[13px] transition-colors duration-150';
    $linkActive = 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F] font-medium shadow-2xs';
    $linkIdle = 'text-stone-600 hover:text-stone-900 hover:bg-stone-100/90 dark:text-stone-400 dark:hover:text-stone-100 dark:hover:bg-white/5 font-normal';
@endphp

<div x-data="{
        tipText: '',
        tipTop: 0,
        showTip(el, text) {
            if (window.innerWidth < 1280 || !document.documentElement.classList.contains('sidebar-collapsed')) return;
            const rect = el.getBoundingClientRect();
            this.tipTop = Math.round(rect.top + rect.height / 2);
            this.tipText = text;
        },
        hideTip() { this.tipText = ''; }
     }"
     @cemara-sidebar-toggled.window="hideTip()">

    {{-- Mobile Backdrop --}}
    <div x-show="mobileSidebarOpen" x-transition.opacity @click="mobileSidebarOpen = false"
         class="fixed inset-0 z-40 bg-black/45 backdrop-blur-xs xl:hidden" style="display: none;">
    </div>

    {{-- Mini-Rail Hover Tooltip --}}
    <template x-teleport="body">
        <div x-show="tipText !== ''" x-cloak :style="`top: ${tipTop}px; left: 4.85rem;`"
             class="fixed -translate-y-1/2 z-[115] pointer-events-none px-2.5 py-1.5 rounded-lg bg-[#161D1A] dark:bg-[#222C28] text-stone-100 text-xs font-medium border border-white/15 shadow-lg whitespace-nowrap"
             x-text="tipText">
        </div>
    </template>

    {{-- Sidebar --}}
    <aside id="sidebar" aria-label="Navigasi Utama" @mouseleave="hideTip()"
        class="fixed inset-y-0 left-0 z-50 w-[15.5rem] bg-white dark:bg-[#121716] border-r border-stone-200/80 dark:border-white/10 flex flex-col h-screen"
        :class="{ 'mobile-open': mobileSidebarOpen }">

        {{-- Brand Header (Dynamic per Tenant) --}}
        <div class="sidebar-brand flex items-center justify-between h-14 px-4 border-b border-stone-200/80 dark:border-white/10 shrink-0">
            <a href="{{ $isManagerOrOwner ? route('app.dashboard') : route('app.pos') }}"
               @mouseenter="showTip($el, @js($currentShopName))" @mouseleave="hideTip()"
               class="flex items-center gap-2.5 min-w-0 group">
                <div class="w-8 h-8 rounded-lg bg-[#F4F1EA] dark:bg-white/95 p-1 flex items-center justify-center shrink-0 border border-stone-200/80 dark:border-transparent">
                    @if($logoPath)
                        <img src="{{ $logoPath }}" alt="{{ $currentShopName }}" class="w-full h-full object-contain">
                    @else
                        <span class="text-xs font-bold text-[#102F15]">{{ $initials }}</span>
                    @endif
                </div>
                <div class="sidebar-brand-text min-w-0">
                    <span class="text-sm font-semibold text-stone-900 dark:text-stone-100 block leading-tight truncate" title="{{ $currentShopName }}">{{ $currentShopName }}</span>
                    <span class="text-[10px] text-stone-500 dark:text-stone-400 font-medium block leading-tight mt-0.5">Back Office</span>
                </div>
            </a>

            <button @click="mobileSidebarOpen = false" type="button" aria-label="Tutup Menu"
                class="xl:hidden text-stone-400 hover:text-stone-700 dark:hover:text-stone-200 p-1.5 rounded-lg hover:bg-stone-100 dark:hover:bg-white/5 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        {{-- Role-Based SaaS Navigation --}}
        <nav class="sidebar-nav flex-1 px-3 py-3 space-y-3.5 overflow-y-auto overflow-x-hidden">
            {{-- Group 1: Utama --}}
            <div class="sidebar-group space-y-0.5">
                <p class="sidebar-group-title px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400 dark:text-stone-500">Utama</p>

                @if($isManagerOrOwner)
                <a href="{{ route('app.dashboard') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Dashboard')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ request()->routeIs('app.dashboard') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    <span class="sidebar-label truncate">Dashboard</span>
                </a>
                @endif

                @if($role !== 'kitchen')
                <a href="{{ route('app.pos') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Kasir (POS)')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ request()->routeIs('app.pos') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <span class="sidebar-label truncate">Kasir (POS)</span>
                </a>
                @endif

                <a href="{{ route('app.transactions') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Transaksi')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ request()->routeIs('app.transactions') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    <span class="sidebar-label truncate">Transaksi</span>
                </a>

                @if($role !== 'kitchen')
                <a href="{{ route('app.shifts') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Shift Kasir')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ request()->routeIs('app.shifts') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="sidebar-label truncate">Shift Kasir</span>
                </a>
                @endif
            </div>

            {{-- Group 2: Katalog & HPP (Owner & Manager) --}}
            @if($isManagerOrOwner)
            <div class="sidebar-group space-y-0.5">
                <p class="sidebar-group-title px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400 dark:text-stone-500">Katalog &amp; HPP</p>

                <a href="{{ route('app.catalog') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Menu & Kategori')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ request()->routeIs('app.catalog') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    <span class="sidebar-label truncate">Menu &amp; Kategori</span>
                </a>

                <a href="{{ route('app.inventory') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Bahan Baku & HPP')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ request()->routeIs('app.inventory') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"></path></svg>
                    <span class="sidebar-label truncate">Bahan Baku &amp; HPP</span>
                </a>
            </div>
            @endif

            {{-- Group 3: Pelanggan & Sistem --}}
            <div class="sidebar-group space-y-0.5">
                <p class="sidebar-group-title px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400 dark:text-stone-500">Pelanggan &amp; Sistem</p>

                @if($role !== 'kitchen')
                <a href="{{ route('app.customers') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Pelanggan & Loyalti')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ request()->routeIs('app.customers') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span class="sidebar-label truncate">Pelanggan &amp; Loyalti</span>
                </a>
                @endif

                @if($isOwner)
                <a href="{{ route('app.users') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Staf & Pengguna')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ request()->routeIs('app.users') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span class="sidebar-label truncate">Staf &amp; Pengguna</span>
                </a>

                <a href="{{ route('app.settings') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Pengaturan Toko')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ request()->routeIs('app.settings') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span class="sidebar-label truncate">Pengaturan Toko</span>
                </a>
                @endif

                @if($tenant)
                <a href="{{ route('self-order.menu', ['tenant' => $tenant->slug]) }}" target="_blank"
                    @mouseenter="showTip($el, 'Self-Order Publik')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                    <span class="sidebar-label truncate">Self-Order Publik</span>
                </a>
                @endif
            </div>
        </nav>

        {{-- Bottom Profile Card --}}
        <div class="sidebar-profile-wrap p-3 border-t border-stone-200/80 dark:border-white/10 shrink-0">
            <div class="sidebar-profile-card flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-stone-50 dark:bg-white/5 border border-stone-200/70 dark:border-white/10">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-7 h-7 rounded-full bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] text-xs font-semibold flex items-center justify-center shrink-0">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="sidebar-profile-text min-w-0">
                        <div class="text-xs font-semibold text-stone-900 dark:text-stone-100 truncate">{{ auth()->user()->name }}</div>
                        <div class="text-[10px] text-stone-500 dark:text-stone-400 capitalize">{{ auth()->user()->role }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>
</div>
