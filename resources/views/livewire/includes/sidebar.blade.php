@php
    $tenant = current_tenant();
    $setting = $tenant?->setting;
    $currentShopName = $setting?->shop_name ?? $tenant?->name ?? 'Tak Kasirin';
    $logoPath = !empty($setting?->shop_logo) ? asset('storage/' . $setting->shop_logo) : null;
    $initials = strtoupper(mb_substr($currentShopName, 0, 2));
    $role = auth()->user()->role;
    $isOwner = $role === 'owner';
    $isManagerOrOwner = in_array($role, ['owner', 'manager'], true);
    $isTenantActive = $tenant ? $tenant->isActive() : true;

    $currentPath = trim(request()->path(), '/');
    if (str_starts_with($currentPath, 'livewire')) {
        $referer = request()->header('Referer') ?? '';
        $currentPath = trim(parse_url($referer, PHP_URL_PATH) ?? '', '/');
    }

    $isNav = function (string $routeName, string $pathSegment) use ($currentPath): bool {
        if (request()->routeIs($routeName)) {
            return true;
        }
        return $currentPath === $pathSegment || str_starts_with($currentPath, $pathSegment . '/');
    };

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

    <div x-show="mobileSidebarOpen" x-transition.opacity @click="mobileSidebarOpen = false"
         class="fixed inset-0 z-40 bg-black/45 backdrop-blur-xs xl:hidden" style="display: none;">
    </div>

    <template x-teleport="body">
        <div x-show="tipText !== ''" x-cloak :style="`top: ${tipTop}px; left: 4.85rem;`"
             class="fixed -translate-y-1/2 z-[115] pointer-events-none px-2.5 py-1.5 rounded-lg bg-[#161D1A] dark:bg-[#222C28] text-stone-100 text-xs font-medium border border-white/15 shadow-lg whitespace-nowrap"
             x-text="tipText">
        </div>
    </template>

    <aside id="sidebar" aria-label="Navigasi Utama" @mouseleave="hideTip()"
        class="fixed inset-y-0 left-0 z-50 w-[15.5rem] bg-white dark:bg-[#121716] border-r border-stone-200/80 dark:border-white/10 flex flex-col h-[100dvh] max-h-[100dvh]"
        :class="{ 'mobile-open': mobileSidebarOpen }">

        {{-- Brand Header (Dynamic per Tenant) --}}
        <div class="sidebar-brand flex items-center justify-between h-14 px-4 border-b border-stone-200/80 dark:border-white/10 shrink-0">
            <a href="{{ $isManagerOrOwner ? route('dashboard') : route('pos.index') }}"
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

        {{-- Navigation (SaaS role-based) --}}
        <nav class="sidebar-nav flex-1 min-h-0 px-3 py-3 space-y-3.5 overflow-y-auto overflow-x-hidden overscroll-contain touch-pan-y" style="-webkit-overflow-scrolling: touch;">
            @if(!$isTenantActive)
                {{-- Saat langganan belum aktif / expired, hanya Langganan & Tagihan yang bisa diakses --}}
                <div class="sidebar-group space-y-0.5">
                    <p class="sidebar-group-title px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400 dark:text-stone-500">Aktivasi Akun</p>
                    <a href="{{ route('app.billing') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                        @mouseenter="showTip($el, 'Langganan & Tagihan')" @mouseleave="hideTip()"
                        class="{{ $linkBase }} {{ $isNav('app.billing', 'app/billing') ? $linkActive : $linkIdle }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        <span class="sidebar-label truncate">Langganan &amp; Tagihan</span>
                    </a>
                </div>
                <div class="space-y-3.5 opacity-35 pointer-events-none select-none" aria-disabled="true">
            @endif
            {{-- Group 1: Utama --}}
            <div class="sidebar-group space-y-0.5">
                <p class="sidebar-group-title px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400 dark:text-stone-500">Utama</p>

                @if($isManagerOrOwner)
                <a href="{{ route('dashboard') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Dashboard')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ ($isNav('dashboard', 'app/dashboard') || $currentPath === 'app') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    <span class="sidebar-label truncate">Dashboard</span>
                </a>
                @endif

                @if(!in_array($role, ['owner', 'kitchen'], true))
                <a href="{{ route('pos.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Kasir (POS)')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('pos.index', 'app/pos') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <span class="sidebar-label truncate">Kasir (POS)</span>
                </a>
                @endif

                <a href="{{ route('transactions.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Transaksi')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('transactions.index', 'app/transactions') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    <span class="sidebar-label truncate">Transaksi</span>
                </a>
            </div>

            {{-- Group 2: Katalog & HPP --}}
            @if($isManagerOrOwner)
            <div class="sidebar-group space-y-0.5">
                <p class="sidebar-group-title px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400 dark:text-stone-500">Katalog &amp; HPP</p>

                <a href="{{ route('products.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Menu Produk')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('products.index', 'app/products') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    <span class="sidebar-label truncate">Menu Produk</span>
                </a>

                <a href="{{ route('categories.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Kategori')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('categories.index', 'app/categories') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                    <span class="sidebar-label truncate">Kategori</span>
                </a>

                @php $hasHppFeature = $tenant?->hasFeature('inventory_hpp') ?? false; @endphp

                <a href="{{ route('addons.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Add-ons & Topping')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('addons.index', 'app/addons') ? $linkActive : $linkIdle }} {{ ! $hasHppFeature ? 'opacity-70' : '' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    <span class="sidebar-label truncate flex-1">Add-ons &amp; Topping</span>
                    @if(! $hasHppFeature)
                        <span class="sidebar-label text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">PRO</span>
                    @endif
                </a>

                <a href="{{ route('ingredients.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Bahan Baku')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('ingredients.index', 'app/ingredients') ? $linkActive : $linkIdle }} {{ ! $hasHppFeature ? 'opacity-70' : '' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"></path></svg>
                    <span class="sidebar-label truncate flex-1">Bahan Baku</span>
                    @if(! $hasHppFeature)
                        <span class="sidebar-label text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">PRO</span>
                    @endif
                </a>

                <a href="{{ route('hpp.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'HPP & Margin')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('hpp.index', 'app/hpp') ? $linkActive : $linkIdle }} {{ ! $hasHppFeature ? 'opacity-70' : '' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <span class="sidebar-label truncate flex-1">HPP &amp; Margin</span>
                    @if(! $hasHppFeature)
                        <span class="sidebar-label text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">PRO</span>
                    @endif
                </a>
            </div>

            {{-- Group 3: Laporan --}}
            <div class="sidebar-group space-y-0.5">
                <p class="sidebar-group-title px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400 dark:text-stone-500">Laporan</p>

                <a href="{{ route('analytics.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Analisis Bisnis')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('analytics.index', 'app/analytics') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"></path></svg>
                    <span class="sidebar-label truncate">Analisis Bisnis</span>
                </a>

                <a href="{{ route('reports.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Ringkasan Penjualan')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('reports.index', 'app/reports') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span class="sidebar-label truncate">Ringkasan Penjualan</span>
                </a>

                <a href="{{ route('stock-management.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Penjualan Menu')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('stock-management.index', 'app/stock-management') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <span class="sidebar-label truncate">Penjualan Menu</span>
                </a>

                <a href="{{ route('shifts.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Shift Kasir')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('shifts.index', 'app/shifts') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="sidebar-label truncate">Shift Kasir</span>
                </a>

                <a href="{{ route('cash-flow.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Arus Kas')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('cash-flow.index', 'app/cash-flow') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span class="sidebar-label truncate">Arus Kas</span>
                </a>
            </div>
            @endif

            {{-- Group 4: Sistem --}}
            <div class="sidebar-group space-y-0.5">
                <p class="sidebar-group-title px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400 dark:text-stone-500">Sistem</p>

                @if($isOwner)
                <a href="{{ route('users.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Pengguna')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('users.index', 'app/users') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span class="sidebar-label truncate">Pengguna</span>
                </a>

                <a href="{{ route('settings.index') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Pengaturan Toko')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('settings.index', 'app/settings') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span class="sidebar-label truncate">Pengaturan Toko</span>
                </a>

                @if($isTenantActive)
                <a href="{{ route('app.billing') }}" @click="if(window.innerWidth < 1280) mobileSidebarOpen = false"
                    @mouseenter="showTip($el, 'Langganan & Tagihan')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $isNav('app.billing', 'app/billing') ? $linkActive : $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                    <span class="sidebar-label truncate">Langganan &amp; Tagihan</span>
                </a>
                @endif
                @endif

                <a href="{{ route('panduan') }}" target="_blank"
                    @mouseenter="showTip($el, 'Panduan Penggunaan')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"></path></svg>
                    <span class="sidebar-label truncate">Panduan</span>
                </a>

                @if(false && $tenant)
                <a href="{{ route('self-order.menu', ['tenant' => $tenant->slug]) }}" target="_blank"
                    @mouseenter="showTip($el, 'Self-Order Publik')" @mouseleave="hideTip()"
                    class="{{ $linkBase }} {{ $linkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                    <span class="sidebar-label truncate">Self-Order Publik</span>
                </a>
                @endif
            </div>
            @if(!$isTenantActive)
                </div>
            @endif
        </nav>

        {{-- Bottom Profile Card --}}
        <div class="sidebar-profile-wrap p-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] border-t border-stone-200/80 dark:border-white/10 shrink-0">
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
                <div x-data="{ showLogoutModal: false }">
                    <button type="button" @click="showLogoutModal = true" title="Keluar" class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </button>

                    <template x-teleport="body">
                        <div x-show="showLogoutModal"
                             x-cloak
                             @keydown.escape.window="showLogoutModal = false"
                             class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
                            <div @click.outside="showLogoutModal = false"
                                 class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#141918] border border-stone-200 dark:border-white/10 shadow-xl p-5 space-y-4">
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-rose-100 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-stone-900 dark:text-stone-100">Keluar dari Back Office?</h3>
                                        <p class="text-xs text-stone-500 dark:text-stone-400 mt-1 leading-relaxed">
                                            Sesi Anda akan diakhiri dan Anda harus login kembali untuk mengakses dashboard outlet.
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-200/80 dark:border-white/10">
                                    <button type="button" @click="showLogoutModal = false"
                                            class="px-3.5 py-2 rounded-xl text-xs font-semibold text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                                        Batal
                                    </button>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit"
                                                class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white transition cursor-pointer">
                                            Ya, Keluar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </aside>
</div>
