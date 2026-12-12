<?php

namespace App\Modules\Quotes\Livewire;

use App\Modules\Quotes\Models\Quote;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Teklif Hattı: the organization's quotes, newest first (spec 0002 R-6). Amounts are formatted by
 * Money, never computed here (docs/architecture.md, Forbidden dependencies 4).
 */
#[Layout('components.layouts.app')]
#[Title('Teklif Hattı')]
class QuoteList extends Component
{
    use WithPagination;

    public const PER_PAGE = 25;

    public function paginationView(): string
    {
        return 'livewire.quotes.pagination';
    }

    public function render(): View
    {
        $this->authorize('viewAny', Quote::class);

        return view('livewire.quotes.list', [
            'quotes' => Quote::query()
                ->with(['customer', 'latestRevision'])
                ->orderByDesc('quoted_on')
                ->orderByDesc('sequence')
                ->paginate(self::PER_PAGE),
            'canCreate' => Gate::allows('create', Quote::class),
            'created' => session('quote-created'),
        ]);
    }
}
