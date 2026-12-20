@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-muted">
            Showing <span class="vnd-num font-bold text-fg">{{ $paginator->firstItem() }}</span>–<span class="vnd-num font-bold text-fg">{{ $paginator->lastItem() }}</span>
            of <span class="vnd-num font-bold text-fg">{{ $paginator->total() }}</span>
        </p>

        <div class="flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="grid size-9 place-items-center rounded-lg border border-line text-subtle"><x-ui.icon name="chevron-left" :size="4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="grid size-9 place-items-center rounded-lg border border-line bg-surface text-muted hover:border-brand/50 hover:text-brand" aria-label="Previous page"><x-ui.icon name="chevron-left" :size="4" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="grid size-9 place-items-center text-xs text-subtle">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="vnd-num grid size-9 place-items-center rounded-lg bg-brand text-xs font-extrabold text-brand-ink">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="vnd-num hidden size-9 place-items-center rounded-lg border border-line bg-surface text-xs font-bold text-muted hover:border-brand/50 hover:text-brand sm:grid" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="grid size-9 place-items-center rounded-lg border border-line bg-surface text-muted hover:border-brand/50 hover:text-brand" aria-label="Next page"><x-ui.icon name="chevron-right" :size="4" /></a>
            @else
                <span class="grid size-9 place-items-center rounded-lg border border-line text-subtle"><x-ui.icon name="chevron-right" :size="4" /></span>
            @endif
        </div>
    </nav>
@endif
