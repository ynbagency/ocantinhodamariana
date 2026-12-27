{{-- Default pagination view (AppServiceProvider): previous, position and next. --}}
@if($paginator->hasPages())
<nav class="pager" aria-label="Páginas">
@if($paginator->onFirstPage())<span class="btn sm" aria-disabled="true" style="opacity:.45">Anterior</span>@else<a class="btn sm" rel="prev" href="{{ $paginator->previousPageUrl() }}">Anterior</a>@endif
<p class="muted">{{ $paginator->firstItem() }} a {{ $paginator->lastItem() }} de {{ $paginator->total() }} · página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</p>
@if($paginator->hasMorePages())<a class="btn sm" rel="next" href="{{ $paginator->nextPageUrl() }}">Seguinte</a>@else<span class="btn sm" aria-disabled="true" style="opacity:.45">Seguinte</span>@endif
</nav>
@endif
