@if (session()->has('status') || session()->has('success') || session()->has('error'))
    @php
        $isError = session()->has('error');
        $msg = session('error') ?? session('success') ?? session('status');
    @endphp
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4500)" x-transition
         class="mb-4 px-4 py-3 rounded-xl text-sm flex items-center justify-between border {{ $isError ? 'bg-rose-50 border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-200' : 'bg-[#EBF2EC] border-[#102F15]/20 text-[#102F15] dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-200' }}">
        <span>{{ $msg }}</span>
        <button @click="show = false" type="button" class="text-xs opacity-70 hover:opacity-100 ml-4">✕</button>
    </div>
@endif
