@if ($paginator->hasPages())
    @php
        $chevronLeft = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="pg-chevron-icon" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>';
        $chevronRight = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="pg-chevron-icon" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';
    @endphp
    <nav class="d-flex align-items-center justify-content-between w-100" aria-label="Navigasi halaman">
        {{-- Mobile Compact View (< 576px) --}}
        <div class="d-flex flex-column align-items-center gap-2 flex-fill d-sm-none">
            <ul class="pagination pagination-sm justify-content-center">
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true" aria-label="Sebelumnya">
                        <span class="page-link" aria-hidden="true">{!! $chevronLeft !!}</span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" title="Sebelumnya">{!! $chevronLeft !!}</a>
                    </li>
                @endif

                <li class="page-item pg-status disabled" aria-current="page">
                    <span class="page-link">Hal {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
                </li>

                @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Selanjutnya" title="Selanjutnya">{!! $chevronRight !!}</a>
                    </li>
                @else
                    <li class="page-item disabled" aria-disabled="true" aria-label="Selanjutnya">
                        <span class="page-link" aria-hidden="true">{!! $chevronRight !!}</span>
                    </li>
                @endif
            </ul>
            <div class="pagination-summary">
                Menampilkan <span class="fw-semibold">{{ number_format($paginator->firstItem(), 0, ',', '.') }}&ndash;{{ number_format($paginator->lastItem(), 0, ',', '.') }}</span> dari <span class="fw-semibold">{{ number_format($paginator->total(), 0, ',', '.') }}</span> entri
            </div>
        </div>

        {{-- Desktop View (>= 576px) --}}
        <div class="d-none flex-sm-fill d-sm-flex flex-wrap align-items-sm-center justify-content-sm-between gap-2">
            <div class="pagination-summary">
                Menampilkan
                <span class="fw-semibold">{{ number_format($paginator->firstItem(), 0, ',', '.') }}&ndash;{{ number_format($paginator->lastItem(), 0, ',', '.') }}</span>
                dari
                <span class="fw-semibold">{{ number_format($paginator->total(), 0, ',', '.') }}</span>
                entri
            </div>

            <div>
                <ul class="pagination">
                    {{-- Previous Page Link --}}
                    @if ($paginator->onFirstPage())
                        <li class="page-item disabled" aria-disabled="true" aria-label="Sebelumnya">
                            <span class="page-link" aria-hidden="true">{!! $chevronLeft !!}</span>
                        </li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" title="Sebelumnya">{!! $chevronLeft !!}</a>
                        </li>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $element)
                        {{-- "Three Dots" Separator --}}
                        @if (is_string($element))
                            <li class="page-item disabled" aria-disabled="true"><span class="page-link pg-ellipsis">{{ $element }}</span></li>
                        @endif

                        {{-- Array Of Links --}}
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                                @else
                                    <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($paginator->hasMorePages())
                        <li class="page-item">
                            <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Selanjutnya" title="Selanjutnya">{!! $chevronRight !!}</a>
                        </li>
                    @else
                        <li class="page-item disabled" aria-disabled="true" aria-label="Selanjutnya">
                            <span class="page-link" aria-hidden="true">{!! $chevronRight !!}</span>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </nav>
@endif
