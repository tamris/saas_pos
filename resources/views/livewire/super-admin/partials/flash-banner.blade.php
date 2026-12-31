@php
    $flashMessage = session('status') ?? session('success') ?? session('error');
    $flashType = session('error') ? 'error' : 'success';
    $flashKey = $flashMessage ? md5($flashMessage . microtime(true)) : 'idle';
@endphp

<div
    wire:key="admin-flash-{{ $flashKey }}"
    x-data="{
        show: {{ $flashMessage ? 'true' : 'false' }},
        type: @js($flashType),
        message: @js($flashMessage ?? ''),
        progress: 100,
        timer: null,
        interval: null,
        startCountdown() {
            this.progress = 100;
            clearTimeout(this.timer);
            clearInterval(this.interval);
            const duration = 3500;
            const step = 50;
            const decrement = (step / duration) * 100;
            this.interval = setInterval(() => {
                this.progress = Math.max(0, this.progress - decrement);
            }, step);
            this.timer = setTimeout(() => this.close(), duration);
        },
        trigger(msg, type = 'success') {
            this.message = msg || 'Berhasil disimpan.';
            this.type = type;
            this.show = true;
            this.startCountdown();
        },
        close() {
            this.show = false;
            clearTimeout(this.timer);
            clearInterval(this.interval);
        }
    }"
    x-init="if (show) startCountdown()"
    x-on:admin-notify.window="trigger($event.detail.message, $event.detail.type || 'success')"
    x-on:platform-settings-saved.window="trigger($event.detail.message, 'success')"
    x-show="show"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 -translate-y-1.5"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 -translate-y-1.5"
    x-cloak
    :class="type === 'error'
        ? 'border-rose-500/25 dark:border-rose-400/25 bg-rose-50 dark:bg-rose-950/35 text-rose-800 dark:text-rose-200'
        : 'border-[#102F15]/20 dark:border-emerald-700/50 bg-[#EBF2EC] dark:bg-emerald-950/35 text-[#102F15] dark:text-emerald-200'"
    class="relative overflow-hidden rounded-xl border"
>
    <div class="px-4 py-2.5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <svg x-show="type !== 'error'" class="w-4 h-4 shrink-0 text-[#102F15] dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            <svg x-show="type === 'error'" x-cloak class="w-4 h-4 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="text-xs font-medium truncate" x-text="message"></p>
        </div>

        <button type="button" @click="close()" aria-label="Tutup notifikasi"
                class="p-1 rounded-md opacity-60 hover:opacity-100 transition cursor-pointer shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div :class="type === 'error' ? 'bg-rose-500/10 dark:bg-white/5' : 'bg-[#102F15]/10 dark:bg-white/5'" class="h-[2px] w-full">
        <div :class="type === 'error' ? 'bg-rose-600 dark:bg-rose-400' : 'bg-[#102F15] dark:bg-emerald-400'"
             class="h-full transition-[width] duration-75 ease-linear"
             :style="`width: ${progress}%`"></div>
    </div>
</div>
