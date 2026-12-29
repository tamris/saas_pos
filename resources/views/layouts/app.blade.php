@php
    $htmlClasses = [];
    if (($_COOKIE['cemara_dark'] ?? null) === '1') {
        $htmlClasses[] = 'dark';
    }
    if (($_COOKIE['cemara_sidebar_collapsed'] ?? null) === '1') {
        $htmlClasses[] = 'sidebar-collapsed';
    }
    $shopName = current_tenant()?->setting?->shop_name ?? current_tenant()?->name ?? 'Tak Kasirin POS';
@endphp
<!DOCTYPE html>
<html lang="id"@if(!empty($htmlClasses)) class="{{ implode(' ', $htmlClasses) }}"@endif>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? $shopName }} — {{ $shopName }}</title>

    {{-- Google Fonts: Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Tailwind CSS CDN & Exact Theme Config from noli_coffee --}}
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
                        pine: {
                            DEFAULT: '#102F15',
                            hover: '#194320',
                            soft: '#EBF2EC',
                        },
                        sand: {
                            DEFAULT: '#D8CBB7',
                            soft: '#F4F1EA',
                        },
                        slate: {
                            850: '#151f32',
                        }
                    }
                }
            }
        }
    </script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <script data-navigate-once>
        (function() {
            function syncRootClasses() {
                try {
                    const isDark = localStorage.getItem('darkMode') === 'true';
                    document.documentElement.classList.toggle('dark', isDark);
                    document.cookie = 'cemara_dark=' + (isDark ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax';

                    const collapsed = window.innerWidth >= 1280 && localStorage.getItem('sidebarOpenDesktop') === 'false';
                    if (window.innerWidth >= 1280) {
                        document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
                    }
                    document.cookie = 'cemara_sidebar_collapsed=' + (collapsed ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax';
                } catch (e) {}
            }
            syncRootClasses();
        })();
    </script>

    <style data-navigate-once>
        [x-cloak] { display: none !important; }
        html { background-color: #F7F7F5; color: #1c1917; }
        html.dark { background-color: #0D1110; color: #f5f5f4; }
        html.dark body { background-color: #0D1110; color: #f5f5f4; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }

        @media (max-width: 1279px) {
            #sidebar { transform: translateX(-100%); width: 15.5rem; }
            #sidebar.mobile-open { transform: translateX(0) !important; }
            .main-content-layout { padding-left: 0 !important; }
        }

        @media (min-width: 1280px) {
            #sidebar { transform: translateX(0); width: 15.5rem; }
            .main-content-layout { padding-left: 15.5rem; }

            html.sidebar-collapsed #sidebar { transform: translateX(0) !important; width: 4.25rem !important; }
            html.sidebar-collapsed .main-content-layout { padding-left: 4.25rem !important; }
            html.sidebar-collapsed #sidebar .sidebar-label,
            html.sidebar-collapsed #sidebar .sidebar-brand-text,
            html.sidebar-collapsed #sidebar .sidebar-profile-text { display: none !important; }
            html.sidebar-collapsed #sidebar .sidebar-brand { justify-content: center; padding-left: 0; padding-right: 0; }
            html.sidebar-collapsed #sidebar .sidebar-nav { padding-left: 0.625rem; padding-right: 0.625rem; }
            html.sidebar-collapsed #sidebar .sidebar-group-title {
                font-size: 0 !important; line-height: 0 !important; height: 1px; padding: 0 !important;
                margin: 0.35rem 0.5rem 0.65rem; background-color: rgba(168, 162, 158, 0.28);
            }
            html.sidebar-collapsed #sidebar .sidebar-link { justify-content: center; padding: 0 !important; width: 2.5rem; height: 2.25rem; margin-left: auto; margin-right: auto; }
        }
    </style>
</head>

<body class="bg-[#F7F7F5] dark:bg-[#0D1110] text-stone-900 dark:text-stone-100 antialiased min-h-screen"
      x-data="{
          mobileSidebarOpen: false,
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
                  window.dispatchEvent(new CustomEvent('cemara-sidebar-toggled'));
              }
          }
      }"
      @keydown.window.ctrl.b.prevent="toggleSidebar()">

    @include('livewire.includes.sidebar')

    <div class="main-content-layout min-h-screen flex flex-col">
        @include('livewire.includes.header', ['title' => $title ?? 'Dashboard'])

        <main class="flex-1 p-4 sm:p-6">
            @include('livewire.includes.flash-toast')
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
