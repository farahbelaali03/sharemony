{{-- Pagination de toutes les listes : « Précédent », numéro de page, « Suivant » --}}
@if ($paginator->hasPages())
    <nav class="pagination-pages" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="muet">« Précédent</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">« Précédent</a>
        @endif

        <span>Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant »</a>
        @else
            <span class="muet">Suivant »</span>
        @endif
    </nav>
@endif
