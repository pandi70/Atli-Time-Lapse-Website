@if ($paginator->total() > 0)
<nav class="pagination">
    <span class="info">Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}</span>
    @if ($paginator->hasPages())
        @if ($paginator->onFirstPage())
            <span class="disabled"><x-admin.icon name="chevron-left" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-admin.icon name="chevron-left" /></a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="disabled">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="active">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"><x-admin.icon name="chevron-right" /></a>
        @else
            <span class="disabled"><x-admin.icon name="chevron-right" /></span>
        @endif
    @endif
</nav>
@endif
