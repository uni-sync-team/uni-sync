@if ($paginator->hasPages())
<nav class="pager" aria-label="Pagination">
    @if (! $paginator->onFirstPage())
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Précédent</a>
    @endif
    <span>Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant ›</a>
    @endif
</nav>
@endif
