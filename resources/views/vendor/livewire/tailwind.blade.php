@php
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

$scrollIntoViewJsSnippet = ($scrollTo !== false)
    ? <<<JS
       (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
    JS
    : '';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-between gap-4">
            {{-- Mobile --}}
            <div class="flex justify-between flex-1 sm:hidden gap-2">
                @if ($paginator->onFirstPage())
                    <span class="px-3.5 py-1.5 text-xs font-medium text-stone-400 dark:text-stone-600 bg-stone-50 dark:bg-white/[0.03] border border-stone-200 dark:border-white/10 rounded-lg cursor-not-allowed">
                        Sebelumnya
                    </span>
                @else
                    <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                            class="px-3.5 py-1.5 text-xs font-medium text-stone-700 dark:text-stone-200 bg-white dark:bg-[#1B2220] border border-stone-200 dark:border-white/10 hover:bg-stone-50 dark:hover:bg-white/10 rounded-lg transition cursor-pointer">
                        Sebelumnya
                    </button>
                @endif

                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                            class="px-3.5 py-1.5 text-xs font-medium text-stone-700 dark:text-stone-200 bg-white dark:bg-[#1B2220] border border-stone-200 dark:border-white/10 hover:bg-stone-50 dark:hover:bg-white/10 rounded-lg transition cursor-pointer">
                        Berikutnya
                    </button>
                @else
                    <span class="px-3.5 py-1.5 text-xs font-medium text-stone-400 dark:text-stone-600 bg-stone-50 dark:bg-white/[0.03] border border-stone-200 dark:border-white/10 rounded-lg cursor-not-allowed">
                        Berikutnya
                    </span>
                @endif
            </div>

            {{-- Desktop --}}
            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                <p class="text-xs text-stone-500 dark:text-stone-400 tabular-nums">
                    Menampilkan <span class="font-semibold text-stone-800 dark:text-stone-200">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-stone-800 dark:text-stone-200">{{ $paginator->lastItem() }}</span>
                    dari <span class="font-semibold text-stone-800 dark:text-stone-200">{{ $paginator->total() }}</span> data
                </p>

                <div class="inline-flex items-center gap-1">
                    {{-- Previous --}}
                    @if ($paginator->onFirstPage())
                        <span class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-stone-200/80 dark:border-white/10 bg-stone-50 dark:bg-white/[0.02] text-stone-300 dark:text-stone-600 cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
                        </span>
                    @else
                        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-stone-200/80 dark:border-white/10 bg-white dark:bg-[#1B2220] text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
                        </button>
                    @endif

                    {{-- Page Numbers --}}
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="w-8 h-8 inline-flex items-center justify-center text-xs text-stone-400">{{ $element }}</span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}"
                                          class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-xs font-semibold tabular-nums bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F]">
                                        {{ $page }}
                                    </span>
                                @else
                                    <button type="button" wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}"
                                            wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-xs font-medium tabular-nums border border-stone-200/80 dark:border-white/10 bg-white dark:bg-[#1B2220] text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                                        {{ $page }}
                                    </button>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next --}}
                    @if ($paginator->hasMorePages())
                        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-stone-200/80 dark:border-white/10 bg-white dark:bg-[#1B2220] text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                        </button>
                    @else
                        <span class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-stone-200/80 dark:border-white/10 bg-stone-50 dark:bg-white/[0.02] text-stone-300 dark:text-stone-600 cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                        </span>
                    @endif
                </div>
            </div>
        </nav>
    @endif
</div>
