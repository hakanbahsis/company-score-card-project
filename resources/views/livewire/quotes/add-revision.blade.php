<div>
    <header class="border-b border-slate-200 bg-white px-8 py-4">
        <a href="{{ route('quotes.show', ['number' => $quote->number]) }}" wire:navigate class="text-sm font-medium text-blue-800 underline">{{ $quote->number }}</a>
        <h1 class="mt-1 text-xl font-semibold">{{ __('quotes.revision.new') }}</h1>
    </header>

    <section class="max-w-2xl px-8 py-6">
        <form wire:submit="save" class="space-y-4 rounded-lg bg-white p-6 shadow-sm" novalidate>
            @error('form')
                <p role="alert" data-testid="quote-changed" class="rounded border border-red-800 bg-red-50 px-4 py-2 text-red-900">{{ $message }}</p>
            @enderror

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
                <label for="revisedOn" class="mb-1 block text-sm font-medium">{{ __('quotes.revision.date') }}</label>
                <input id="revisedOn" type="date" wire:model="revisedOn" max="{{ $today }}"
                    class="rounded border border-slate-400 px-3 py-2 focus:border-blue-700 focus:outline-2 focus:outline-blue-700"
                    @error('revisedOn') aria-invalid="true" aria-describedby="revisedOn-error" @enderror>
                @error('revisedOn')
                    <p id="revisedOn-error" class="mt-1 text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="rounded bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800 disabled:opacity-60">{{ __('quotes.revision.save') }}</button>
                <a href="{{ route('quotes.show', ['number' => $quote->number]) }}" wire:navigate class="text-sm font-medium text-blue-800 underline">{{ __('quotes.cancel') }}</a>
            </div>
        </form>
    </section>
</div>
