{{-- Teklif Hattı paging, in Turkish (spec 0002 R-6; VERIFY round 1, L-4). --}}
<div>
    @if ($paginator->hasPages())
        <nav aria-label="{{ __('quotes.pagination.label') }}" class="flex items-center justify-between gap-4 text-sm" data-testid="quotes-pagination">
            <p class="text-slate-700">{{ __('quotes.pagination.summary', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</p>
            <div class="flex gap-2">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="rounded border border-slate-300 px-3 py-1.5 text-slate-500">{{ __('quotes.pagination.previous') }}</span>
                @else
                    <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled"
                        class="rounded border border-slate-400 px-3 py-1.5 font-medium text-blue-800 hover:bg-slate-100 focus:outline-2 focus:outline-blue-700">{{ __('quotes.pagination.previous') }}</button>
                @endif
                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled"
                        class="rounded border border-slate-400 px-3 py-1.5 font-medium text-blue-800 hover:bg-slate-100 focus:outline-2 focus:outline-blue-700">{{ __('quotes.pagination.next') }}</button>
                @else
                    <span aria-disabled="true" class="rounded border border-slate-300 px-3 py-1.5 text-slate-500">{{ __('quotes.pagination.next') }}</span>
                @endif
            </div>
        </nav>
    @endif
</div>
