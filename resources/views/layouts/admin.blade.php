@php
    $htmlClasses = [];
    if (($_COOKIE['cemara_dark'] ?? null) === '1') {
        $htmlClasses[] = 'dark';
    }
    if (($_COOKIE['cemara_sidebar_collapsed'] ?? null) === '1') {
        $htmlClasses[] = 'sidebar-collapsed';
    }
@endphp
<!DOCTYPE html>
<html lang="id"@if(!empty($htmlClasses)) class="{{ implode(' ', $htmlClasses) }}"@endif>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Super Admin' }} - Tak Kasirin</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com" data-navigate-once></script>
    <script data-navigate-once>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    colors: {
                        pine: { DEFAULT: '#102F15', hover: '#194320', soft: '#EBF2EC' },
                        sand: { DEFAULT: '#D8CBB7', soft: '#F4F1EA' },
                    }
                }
            }
        }
    </script>

    @livewireStyles

    <script data-navigate-once>
        (function() {
            try {
                const isDark = localStorage.getItem('darkMode') === 'true';
                document.documentElement.classList.toggle('dark', isDark);
                const collapsed = window.innerWidth >= 1280 && localStorage.getItem('sidebarOpenDesktop') === 'false';
                if (window.innerWidth >= 1280) {
                    document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
                }
            } catch (e) {}
        })();
    </script>

    <style data-navigate-once>
        [x-cloak] { display: none !important; }
        html { background-color: #F7F7F5; color: #1c1917; }
        html.dark { background-color: #0D1110; color: #f5f5f4; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }

        @media (max-width: 1279px) {
            #sidebar { transform: translateX(-100%); width: 15.5rem; }
            #sidebar.mobile-open { transform: translateX(0) !important; }
            .main-content-layout { padding-left: 0 !important; }
        }

        @media (min-width: 1280px) {
            #sidebar { transform: translateX(0); width: 15.5rem; }
            .main-content-layout { padding-left: 15.5rem; }
            html.sidebar-collapsed #sidebar { width: 4.25rem !important; }
            html.sidebar-collapsed .main-content-layout { padding-left: 4.25rem !important; }
            html.sidebar-collapsed #sidebar .sidebar-label,
            html.sidebar-collapsed #sidebar .sidebar-brand-text,
            html.sidebar-collapsed #sidebar .sidebar-profile-text { display: none !important; }
            html.sidebar-collapsed #sidebar .sidebar-brand { justify-content: center; padding: 0; }
            html.sidebar-collapsed #sidebar .sidebar-group-title { display: none !important; }
            html.sidebar-collapsed #sidebar .sidebar-link { justify-content: center; padding: 0 !important; width: 2.5rem; height: 2.25rem; margin: 0 auto; }
            html.sidebar-collapsed #sidebar .sidebar-profile-wrap { padding: 0.5rem; }
            html.sidebar-collapsed #sidebar .sidebar-profile-card { flex-direction: column; padding: 0.375rem; gap: 0.375rem; justify-content: center; }
        }
    </style>
</head>

<body class="bg-[#F7F7F5] dark:bg-[#0D1110] text-stone-900 dark:text-stone-100 antialiased min-h-screen"
      x-data="{
          mobileSidebarOpen: false,
          showLogoutModal: false,
          darkMode: localStorage.getItem('darkMode') === 'true',
          toggleDark() {
              this.darkMode = !this.darkMode;
              localStorage.setItem('darkMode', this.darkMode);
              document.documentElement.classList.toggle('dark', this.darkMode);
              document.cookie = 'cemara_dark=' + (this.darkMode ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax';
          },
          toggleSidebar() {
              if (window.innerWidth < 1280) {
                  this.mobileSidebarOpen = !this.mobileSidebarOpen;
              } else {
                  const collapsed = !document.documentElement.classList.contains('sidebar-collapsed');
                  document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
                  localStorage.setItem('sidebarOpenDesktop', collapsed ? 'false' : 'true');
                  document.cookie = 'cemara_sidebar_collapsed=' + (collapsed ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax';
              }
          }
      }"
      @keydown.window.ctrl.b.prevent="toggleSidebar()">

    {{-- Mobile Backdrop --}}
    <div x-show="mobileSidebarOpen" x-transition.opacity @click="mobileSidebarOpen = false"
         class="fixed inset-0 z-40 bg-black/45 backdrop-blur-xs xl:hidden" style="display: none;">
    </div>

    {{-- Super Admin Sidebar (Exact Back Office Vibes) --}}
    <aside id="sidebar"
           class="fixed inset-y-0 left-0 z-50 w-[15.5rem] bg-white dark:bg-[#121716] border-r border-stone-200/80 dark:border-white/10 flex flex-col h-[100dvh] max-h-[100dvh]"
           :class="{ 'mobile-open': mobileSidebarOpen }">
        <div class="sidebar-brand flex items-center justify-between h-14 px-4 border-b border-stone-200/80 dark:border-white/10 shrink-0">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('images/logo-icon.png') }}" alt="Tak Kasirin" class="w-8 h-8 rounded-lg object-cover shrink-0">
                <div class="sidebar-brand-text min-w-0">
                    <span class="text-sm font-semibold text-stone-900 dark:text-stone-100 block leading-tight truncate">Tak Kasirin</span>
                    <span class="text-[10px] text-stone-500 dark:text-stone-400 font-medium block leading-tight mt-0.5">Super Admin</span>
                </div>
            </a>
        </div>

        @php
            $adminLinkBase = 'sidebar-link flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[13px] transition-colors';
            $adminLinkActive = 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F] font-medium shadow-2xs';
            $adminLinkIdle = 'text-stone-600 hover:text-stone-900 hover:bg-stone-100/90 dark:text-stone-400 dark:hover:text-stone-100 dark:hover:bg-white/5';
        @endphp
        <nav class="flex-1 min-h-0 px-3 py-3 space-y-3.5 overflow-y-auto overflow-x-hidden overscroll-contain touch-pan-y" style="-webkit-overflow-scrolling: touch;">
            <div class="space-y-0.5">
                <p class="sidebar-group-title px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400 dark:text-stone-500">Platform SaaS</p>

                <a href="{{ route('admin.dashboard') }}" class="{{ $adminLinkBase }} {{ request()->routeIs('admin.dashboard') ? $adminLinkActive : $adminLinkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    <span class="sidebar-label truncate">Dashboard</span>
                </a>

                <a href="{{ route('admin.tenants') }}" class="{{ $adminLinkBase }} {{ request()->routeIs('admin.tenants') ? $adminLinkActive : $adminLinkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    <span class="sidebar-label truncate">Kelola Tenant</span>
                </a>

                <a href="{{ route('admin.subscriptions') }}" class="{{ $adminLinkBase }} {{ request()->routeIs('admin.subscriptions') ? $adminLinkActive : $adminLinkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                    <span class="sidebar-label truncate">Tagihan &amp; Pembayaran</span>
                </a>

                <a href="{{ route('admin.plans') }}" class="{{ $adminLinkBase }} {{ request()->routeIs('admin.plans') ? $adminLinkActive : $adminLinkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                    <span class="sidebar-label truncate">Paket &amp; Harga</span>
                </a>

                <a href="{{ route('admin.app-releases') }}" class="{{ $adminLinkBase }} {{ request()->routeIs('admin.app-releases') ? $adminLinkActive : $adminLinkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <span class="sidebar-label truncate">Rilis Aplikasi</span>
                </a>

                <a href="{{ route('admin.platform-settings') }}" class="{{ $adminLinkBase }} {{ request()->routeIs('admin.platform-settings') ? $adminLinkActive : $adminLinkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span class="sidebar-label truncate">Pengaturan Platform</span>
                </a>

                <a href="{{ route('landing') }}" target="_blank" class="{{ $adminLinkBase }} {{ $adminLinkIdle }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                    <span class="sidebar-label truncate">Landing Page</span>
                </a>
            </div>
        </nav>

        {{-- Profile Card --}}
        <div class="sidebar-profile-wrap p-3 border-t border-stone-200/80 dark:border-white/10 shrink-0">
            <div class="sidebar-profile-card flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-stone-50 dark:bg-white/5 border border-stone-200/70 dark:border-white/10">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-7 h-7 rounded-full bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] text-xs font-semibold flex items-center justify-center shrink-0">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="sidebar-profile-text min-w-0">
                        <div class="text-xs font-semibold text-stone-900 dark:text-stone-100 truncate">{{ auth()->user()->name }}</div>
                        <div class="text-[10px] text-stone-500 dark:text-stone-400">Super Admin</div>
                    </div>
                </div>
                <button type="button" @click="showLogoutModal = true" title="Keluar" class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                </button>
            </div>
        </div>
    </aside>

    {{-- Main Layout --}}
    <div class="main-content-layout min-h-screen flex flex-col">
        <header class="sticky top-0 z-30 flex items-center justify-between h-14 px-4 sm:px-6 bg-[#F7F7F5]/90 dark:bg-[#0D1110]/90 backdrop-blur-md border-b border-stone-200/80 dark:border-white/10">
            <div class="flex items-center gap-3 min-w-0">
                <button @click.stop="toggleSidebar()" type="button"
                        class="text-stone-500 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-100 p-1.5 rounded-lg hover:bg-stone-200/60 dark:hover:bg-white/10 transition-colors cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5a1.5 1.5 0 011.5 1.5v10.5a1.5 1.5 0 01-1.5 1.5H3.75a1.5 1.5 0 01-1.5-1.5V6.75a1.5 1.5 0 011.5-1.5zM9 5.25v13.5" /></svg>
                </button>
                <h1 class="text-sm sm:text-[15px] font-semibold text-stone-900 dark:text-stone-100 truncate">{{ $title ?? 'Kelola Tenant' }}</h1>
            </div>

            <button @click="toggleDark()" type="button"
                    class="p-1.5 rounded-lg text-stone-500 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-100 hover:bg-stone-200/60 dark:hover:bg-white/10 transition-colors cursor-pointer"
                    title="Ganti Tema Terang / Gelap">
                <svg x-show="!darkMode" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                <svg x-show="darkMode" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
            </button>
        </header>

        <main class="flex-1 p-4 sm:p-6 max-w-[1680px] w-full mx-auto">
            {{ $slot }}
        </main>
    </div>

    {{-- Modal Konfirmasi Logout --}}
    <div x-show="showLogoutModal"
         x-cloak
         @keydown.escape.window="showLogoutModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
        <div @click.outside="showLogoutModal = false"
             class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#141918] border border-stone-200 dark:border-white/10 shadow-xl p-5 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-100 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-stone-900 dark:text-stone-100">Keluar dari Super Admin?</h3>
                    <p class="text-xs text-stone-500 dark:text-stone-400 mt-1 leading-relaxed">
                        Sesi Anda akan diakhiri dan Anda harus login kembali untuk mengakses panel Super Admin.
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

    @livewireScripts
</body>
</html>
