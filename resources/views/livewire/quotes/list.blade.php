<div>
    <header class="flex items-center justify-between border-b border-slate-200 bg-white px-8 py-4">
        <h1 class="text-xl font-semibold">{{ __('quotes.list_title') }}</h1>
        @if ($canCreate)
            <a href="{{ route('quotes.create') }}" data-testid="new-quote" wire:navigate
                class="rounded bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">{{ __('quotes.new') }}</a>
        @endif
    </header>

    <section class="px-8 py-6">
        @if ($created)
            <p role="status" data-testid="quote-created" class="mb-4 rounded border border-green-700 bg-green-50 px-4 py-2 text-green-900">
                {{ __('quotes.created', ['number' => $created]) }}</p>
        @endif

        <p class="mb-4 text-sm text-slate-700" data-testid="vat-note">{{ __('quotes.vat_note') }}</p>

        @if ($quotes->isEmpty())
            <div class="rounded-lg bg-white p-8 text-center shadow-sm" data-testid="quotes-empty">
                <p class="font-medium">{{ __('quotes.empty') }}</p>
                <p class="mt-1 text-sm text-slate-700">{{ __('quotes.empty_hint') }}</p>
            </div>
        @else
            <table class="w-full rounded-lg bg-white text-left text-sm shadow-sm" data-testid="quotes-table">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-700">
                    <tr>
                        @foreach (['number', 'customer', 'title', 'status', 'amount', 'quoted_on'] as $column)
                            <th scope="col" class="px-4 py-3 {{ $column === 'amount' ? 'text-right' : '' }}">{{ __('quotes.columns.'.$column) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($quotes as $quote)
                        <tr class="border-b border-slate-100" data-testid="quote-row">
                            <td class="px-4 py-3 font-medium"><a href="{{ route('quotes.show', ['number' => $quote->number]) }}" wire:navigate class="text-blue-800 underline">{{ $quote->number }}</a></td>
                            <td class="px-4 py-3">{{ $quote->customer->name }}</td>
                            <td class="px-4 py-3">{{ $quote->title }}</td>
                            <td class="px-4 py-3">{{ $quote->status->label() }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $quote->latestRevision?->money()->format() }}</td>
                            <td class="px-4 py-3">{{ $quote->quoted_on->format('d.m.Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-4">{{ $quotes->links() }}</div>
        @endif
    </section>
</div>
