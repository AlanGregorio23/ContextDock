@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigazione pagine" class="pagination-wrapper">
        <div class="pagination-info">
            <span>
                Mostrando
                <strong>{{ $paginator->firstItem() ?? 0 }}</strong>
                a
                <strong>{{ $paginator->lastItem() ?? 0 }}</strong>
                di
                <strong>{{ $paginator->total() }}</strong>
                risultati
            </span>
        </div>

        <ul class="pagination-pills" role="list">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li aria-disabled="true" aria-label="Precedente">
                    <span class="pagination-pill disabled">
                        <x-icon name="chevron-left" class="w-3.5 h-3.5" />
                        <span class="sr-only">Precedente</span>
                    </span>
                </li>
            @else
                <li>
                    <button type="button" wire:click="previousPage" wire:loading.attr="disabled" rel="prev" class="pagination-pill" aria-label="Precedente">
                        <x-icon name="chevron-left" class="w-3.5 h-3.5" />
                        <span class="sr-only">Precedente</span>
                    </button>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li aria-disabled="true">
                        <span class="pagination-pill ellipsis">{{ $element }}</span>
                    </li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li aria-current="page">
                                <span class="pagination-pill active">{{ $page }}</span>
                            </li>
                        @else
                            <li>
                                <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled" class="pagination-pill" aria-label="Vai a pagina {{ $page }}">
                                    {{ $page }}
                                </button>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li>
                    <button type="button" wire:click="nextPage" wire:loading.attr="disabled" rel="next" class="pagination-pill" aria-label="Successiva">
                        <x-icon name="chevron-right" class="w-3.5 h-3.5" />
                        <span class="sr-only">Successiva</span>
                    </button>
                </li>
            @else
                <li aria-disabled="true" aria-label="Successiva">
                    <span class="pagination-pill disabled">
                        <x-icon name="chevron-right" class="w-3.5 h-3.5" />
                        <span class="sr-only">Successiva</span>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
