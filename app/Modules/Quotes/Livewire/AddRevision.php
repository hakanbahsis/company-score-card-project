<?php

namespace App\Modules\Quotes\Livewire;

use App\Modules\Access\Models\User;
use App\Modules\Quotes\Actions\AddRevision as AddRevisionAction;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Exceptions\QuoteChanged;
use App\Modules\Quotes\Models\Quote;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The new-revision form (spec 0003 R-3…R-5, R-9): filled from the latest revision; Owner and Sales
 * only, the Action checks again. The quote and the revision the user saw are locked ids (plan 0003 R2).
 */
#[Layout('components.layouts.app')]
class AddRevision extends Component
{
    #[Locked]
    public int $quoteId;

    #[Locked]
    public int $expectedRevision;

    public string $amount = '';

    public string $scopeNote = '';

    public string $revisedOn = '';

    public function mount(string $number): void
    {
        $quote = Quote::query()->with('latestRevision')->where('number', $number)->first() ?? abort(404);
        $this->authorize('addRevision', $quote);
        $latest = $quote->latestRevision ?? abort(404);

        $this->quoteId = $quote->id;
        $this->expectedRevision = $latest->revision;
        $this->amount = $latest->money()->format();
        $this->scopeNote = $latest->scope_note ?? '';
        $this->revisedOn = CreateDraftQuote::today()->toDateString();
    }

    public function save(AddRevisionAction $addRevision): void
    {
        $this->validate(AddRevisionAction::rules());
        $quote = $this->quote();

        /** @var User $user */
        $user = auth()->user();

        try {
            $revision = $addRevision->handle($user, $quote, $this->expectedRevision, $this->only(['amount', 'scopeNote', 'revisedOn']));
        } catch (QuoteChanged) {
            $this->addError('form', __('quotes.changed'));

            return;
        }

        session()->flash('revision-added', 'R'.$revision->revision);
        $this->redirectRoute('quotes.show', ['number' => $quote->number]);
    }

    public function render(): View
    {
        $quote = $this->quote();

        return view('livewire.quotes.add-revision', [
            'quote' => $quote,
            'today' => CreateDraftQuote::today()->toDateString(),
        ])->title(__('quotes.revision.title', ['number' => $quote->number]));
    }

    private function quote(): Quote
    {
        return Quote::query()->findOrFail($this->quoteId);
    }
}
