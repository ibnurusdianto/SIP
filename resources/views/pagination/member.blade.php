@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex items-center justify-between gap-4">
        <div class="flex flex-1 justify-between sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-400 cursor-not-allowed">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    Sebelumnya
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    Berikutnya
                </a>
            @else
                <span class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-400 cursor-not-allowed">
                    Berikutnya
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-end">
            <span class="isolate inline-flex -space-x-px rounded-lg shadow-xs">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Halaman sebelumnya" class="relative inline-flex items-center rounded-l-lg border border-slate-300 bg-slate-50 px-2.5 py-2 text-slate-400 cursor-not-allowed">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="relative inline-flex items-center rounded-l-lg border border-slate-300 bg-white px-2.5 py-2 text-slate-600 hover:bg-slate-50 hover:text-blue-600 focus-visible:z-20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="relative inline-flex items-center border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-500">
                            {{ $element }}
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="relative z-10 inline-flex items-center border border-blue-600 bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white focus-visible:outline-none">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="Menuju halaman {{ $page }}" class="relative inline-flex items-center border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 focus-visible:z-20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="relative inline-flex items-center rounded-r-lg border border-slate-300 bg-white px-2.5 py-2 text-slate-600 hover:bg-slate-50 hover:text-blue-600 focus-visible:z-20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Halaman berikutnya" class="relative inline-flex items-center rounded-r-lg border border-slate-300 bg-slate-50 px-2.5 py-2 text-slate-400 cursor-not-allowed">
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </span>
                @endif
            </span>
        </div>
    </nav>
@endif
