<?php

namespace App\Modules\Quotes\Livewire;

use App\Modules\Access\Models\User;
use App\Modules\Customers\Actions\FindOrCreateCustomer;
use App\Modules\Customers\Actions\SuggestCustomers;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Models\Quote;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The new-quote form (spec 0002 R-1…R-4, G6). Only Owner and Sales reach it; the Action checks again.
 */
#[Layout('components.layouts.app')]
#[Title('Yeni teklif')]
class CreateQuote extends Component
{
    public string $customerName = '';

    public string $title = '';

    public string $amount = '';

    public string $scopeNote = '';

    public string $quotedOn = '';

    public function mount(): void
    {
        $this->authorize('create', Quote::class);

        $this->quotedOn = CreateDraftQuote::today()->toDateString();
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function suggestions(): array
    {
        return app(SuggestCustomers::class)->handle($this->customerName);
    }

    #[Computed]
    public function isNewCustomer(): bool
    {
        return trim($this->customerName) !== '' && ! app(FindOrCreateCustomer::class)->exists($this->customerName);
    }

    public function chooseCustomer(string $name): void
    {
        $this->customerName = $name;
    }

    public function save(CreateDraftQuote $createDraftQuote): void
    {
        $this->fill(CreateDraftQuote::normalized($this->only(['customerName', 'title', 'scopeNote'])));
        $this->validate(CreateDraftQuote::rules());

        /** @var User $user */
        $user = auth()->user();
        $quote = $createDraftQuote->handle($user, $this->only(['customerName', 'title', 'amount', 'scopeNote', 'quotedOn']));

        session()->flash('quote-created', $quote->number);
        $this->redirectRoute('quotes.index');
    }

    public function render(): View
    {
        return view('livewire.quotes.create', [
            'today' => CreateDraftQuote::today()->toDateString(),
            'earliest' => CreateDraftQuote::EARLIEST_DATE,
        ]);
    }
}
