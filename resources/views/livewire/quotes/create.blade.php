<div>
    <header class="border-b border-slate-200 bg-white px-8 py-4">
        <h1 class="text-xl font-semibold">{{ __('quotes.create_title') }}</h1>
    </header>

    <section class="max-w-2xl px-8 py-6">
        {{-- saving: set on submit so a name commit still waiting on its 250 ms delay is not sent after save;
             it would use up the success message before Teklif Hattı opens (VERIFY round 2, L-1). Typing again
             clears it, so suggestions keep working after a failed save. --}}
        <form wire:submit="save" x-data="{ saving: false }" @submit="saving = true" class="space-y-4 rounded-lg bg-white p-6 shadow-sm" novalidate>
            {{-- Customer: a combobox; arrows move through suggestions, Enter picks, Escape closes (G6, AC-12).
                 x-data stays the same text on every render, so Livewire's morph keeps the Alpine state (open,
                 active); the number of options is read from the list itself (VERIFY round 1, M-1). The name
                 is a deferred model sent every 250 ms while typing and always with save, so Enter right
                 after typing never saves without it (VERIFY round 1, L-1). --}}
            <div x-data="{ open: false, active: -1, count: 0,
                           sync() { this.count = this.$refs.list.querySelectorAll('[role=option]').length; if (this.active >= this.count) this.active = -1 } }"
                 x-init="sync(); new MutationObserver(() => sync()).observe($refs.list, { childList: true })">
                <label for="customerName" class="mb-1 block text-sm font-medium">{{ __('quotes.columns.customer') }}</label>
                <input id="customerName" type="text" autocomplete="off" wire:model="customerName" x-on:input.debounce.250ms="if (! saving) $wire.$commit()"
                    role="combobox" aria-autocomplete="list" aria-controls="customer-suggestions"
                    :aria-expanded="open && count > 0 ? 'true' : 'false'"
                    :aria-activedescendant="active >= 0 ? 'customer-option-' + active : null"
                    @focus="open = true" @input="saving = false; open = true; active = -1"
                    @keydown.arrow-down.prevent="open = true; active = Math.min(active + 1, count - 1)"
                    @keydown.arrow-up.prevent="active = Math.max(active - 1, -1)"
                    @keydown.enter="if (open && active >= 0) { $event.preventDefault(); document.getElementById('customer-option-' + active).click(); open = false; active = -1 }"
                    @keydown.escape="open = false; active = -1" @blur="setTimeout(() => open = false, 150)"
                    class="w-full rounded border border-slate-400 px-3 py-2 focus:border-blue-700 focus:outline-2 focus:outline-blue-700"
                    @error('customerName') aria-invalid="true" aria-describedby="customerName-error" @enderror>
                <ul id="customer-suggestions" role="listbox" x-ref="list" aria-label="{{ __('quotes.suggestions') }}" x-show="open && count > 0"
                    class="mt-1 rounded border border-slate-300 bg-white shadow-sm">
                    @foreach ($this->suggestions as $i => $suggestion)
                        <li id="customer-option-{{ $i }}" role="option" wire:key="customer-option-{{ $i }}"
                            :aria-selected="active === {{ $i }} ? 'true' : 'false'"
                            :class="active === {{ $i }} ? 'bg-blue-100' : ''"
                            wire:click="chooseCustomer(@js($suggestion))" class="cursor-pointer px-3 py-2">{{ $suggestion }}</li>
                    @endforeach
                </ul>
                @if ($this->isNewCustomer)
                    <p class="mt-1 text-sm text-slate-700" data-testid="new-customer-hint">{{ __('quotes.new_customer_hint') }}</p>
                @endif
                @error('customerName')
                    <p id="customerName-error" class="mt-1 text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="title" class="mb-1 block text-sm font-medium">{{ __('quotes.columns.title') }}</label>
                <input id="title" type="text" wire:model="title" maxlength="120"
                    class="w-full rounded border border-slate-400 px-3 py-2 focus:border-blue-700 focus:outline-2 focus:outline-blue-700"
                    @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                @error('title')
                    <p id="title-error" class="mt-1 text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="amount" class="mb-1 block text-sm font-medium">{{ __('quotes.columns.amount') }} (₺, {{ __('quotes.vat_note') }})</label>
                <input id="amount" type="text" inputmode="decimal" wire:model="amount"
                    class="w-full rounded border border-slate-400 px-3 py-2 focus:border-blue-700 focus:outline-2 focus:outline-blue-700"
                    @error('amount') aria-invalid="true" aria-describedby="amount-help amount-error" @else aria-describedby="amount-help" @enderror>
                <p id="amount-help" class="mt-1 text-sm text-slate-700">{{ __('quotes.amount_help') }}</p>
                @error('amount')
                    <p id="amount-error" class="mt-1 text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="scopeNote" class="mb-1 block text-sm font-medium">{{ __('quotes.fields.scope_note') }}</label>
                <textarea id="scopeNote" wire:model="scopeNote" rows="4" maxlength="2000"
                    class="w-full rounded border border-slate-400 px-3 py-2 focus:border-blue-700 focus:outline-2 focus:outline-blue-700"
                    @error('scopeNote') aria-invalid="true" aria-describedby="scopeNote-error" @enderror></textarea>
                @error('scopeNote')
                    <p id="scopeNote-error" class="mt-1 text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="quotedOn" class="mb-1 block text-sm font-medium">{{ __('quotes.fields.quoted_on') }}</label>
                <input id="quotedOn" type="date" wire:model="quotedOn" min="{{ $earliest }}" max="{{ $today }}"
                    class="rounded border border-slate-400 px-3 py-2 focus:border-blue-700 focus:outline-2 focus:outline-blue-700"
                    @error('quotedOn') aria-invalid="true" aria-describedby="quotedOn-error" @enderror>
                @error('quotedOn')
                    <p id="quotedOn-error" class="mt-1 text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="rounded bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800 disabled:opacity-60">{{ __('quotes.save') }}</button>
                <a href="{{ route('quotes.index') }}" class="text-sm font-medium text-blue-800 underline">{{ __('quotes.cancel') }}</a>
            </div>
        </form>
    </section>
</div>
