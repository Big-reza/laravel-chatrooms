@if ($paginator->hasPages())
    <nav class="pager" aria-label="صفحه‌بندی">
        <button type="button" class="btn btn-ghost btn-sm" wire:click="previousPage('{{ $paginator->getPageName() }}')" @disabled($paginator->onFirstPage())>قبلی</button>
        <span>صفحهٔ {{ $paginator->currentPage() }} از {{ $paginator->lastPage() }}</span>
        <button type="button" class="btn btn-ghost btn-sm" wire:click="nextPage('{{ $paginator->getPageName() }}')" @disabled(! $paginator->hasMorePages())>بعدی</button>
    </nav>
@endif
