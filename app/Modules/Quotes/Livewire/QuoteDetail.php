<?php

namespace App\Modules\Quotes\Livewire;

use App\Modules\Audit\Actions\HistoryOf;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Models\Quote;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One quote: its revisions, newest first, and its history (spec 0003 R-1, R-2, R-6). The quote is kept
 * as a locked id and read through the organization scope on every request: Livewire would restore a
 * model property without the scope (plan 0003 R2).
 */
#[Layout('components.layouts.app')]
class QuoteDetail extends Component
{
    #[Locked]
    public int $quoteId;

    public function mount(string $number): void
    {
        // Another organization's quote is not found: a 403 would tell that it exists (R-8).
        $quote = Quote::query()->where('number', $number)->first() ?? abort(404);
        $this->authorize('view', $quote);

        $this->quoteId = $quote->id;
    }

    public function render(HistoryOf $history): View
    {
        $quote = Quote::query()
            ->with(['customer', 'revisions' => fn ($revisions) => $revisions->orderByDesc('revision')])
            ->findOrFail($this->quoteId);

        return view('livewire.quotes.detail', [
            'quote' => $quote,
            'history' => $history->handle($quote),
            'canAddRevision' => Gate::allows('addRevision', $quote),
            'added' => session('revision-added'),
            'timezone' => CreateDraftQuote::TIMEZONE,
        ])->title($quote->number);
    }
}
