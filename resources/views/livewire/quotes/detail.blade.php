<div>
    <header class="flex items-center justify-between border-b border-slate-200 bg-white px-8 py-4">
        <div>
            <a href="{{ route('quotes.index') }}" wire:navigate class="text-sm font-medium text-blue-800 underline">{{ __('quotes.revision.back') }}</a>
            <h1 class="mt-1 text-xl font-semibold" data-testid="quote-number">{{ $quote->number }}</h1>
        </div>
        @if ($canAddRevision)
            <a href="{{ route('quotes.revise', ['number' => $quote->number]) }}" wire:navigate data-testid="new-revision"
                class="rounded bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">{{ __('quotes.revision.new') }}</a>
        @endif
    </header>

    <section class="max-w-4xl space-y-6 px-8 py-6">
        @if ($added)
            <p role="status" data-testid="revision-added" class="rounded border border-green-700 bg-green-50 px-4 py-2 text-green-900">
                {{ __('quotes.revision.added', ['revision' => $added]) }}</p>
        @endif

        <dl class="grid grid-cols-2 gap-x-8 gap-y-3 rounded-lg bg-white p-6 text-sm shadow-sm" data-testid="quote-summary">
            <div><dt class="text-slate-700">{{ __('quotes.columns.customer') }}</dt><dd class="font-medium">{{ $quote->customer->name }}</dd></div>
            <div><dt class="text-slate-700">{{ __('quotes.columns.title') }}</dt><dd class="font-medium">{{ $quote->title }}</dd></div>
            <div><dt class="text-slate-700">{{ __('quotes.columns.status') }}</dt><dd class="font-medium">{{ $quote->status->label() }}</dd></div>
            <div><dt class="text-slate-700">{{ __('quotes.fields.current_amount') }}</dt>
                <dd class="font-medium tabular-nums" data-testid="current-amount">{{ $quote->revisions->first()?->money()->format() }}</dd></div>
        </dl>
        <p class="text-sm text-slate-700" data-testid="vat-note">{{ __('quotes.vat_note') }}</p>

        <div>
            <h2 class="mb-2 text-lg font-semibold">{{ __('quotes.revision.list') }}</h2>
            <table class="w-full rounded-lg bg-white text-left text-sm shadow-sm" data-testid="revisions">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3">{{ __('quotes.revision.number') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('quotes.columns.amount') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('quotes.revision.date') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('quotes.fields.scope_note') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($quote->revisions as $revision)
                        <tr class="border-b border-slate-100 align-top" data-testid="revision-row">
                            <td class="px-4 py-3 font-medium">R{{ $revision->revision }}
                                @if ($loop->first)
                                    <span class="ml-1 rounded bg-green-100 px-2 py-0.5 text-xs font-medium text-green-900" data-testid="current">{{ __('quotes.revision.current') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $revision->money()->format() }}</td>
                            <td class="px-4 py-3">{{ $revision->revised_on->format('d.m.Y') }}</td>
                            <td class="whitespace-pre-line px-4 py-3">{{ $revision->scope_note }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>
            <h2 class="mb-2 text-lg font-semibold">{{ __('audit.history') }}</h2>
            @if ($history->isEmpty())
                <p class="rounded-lg bg-white p-6 text-sm text-slate-700 shadow-sm" data-testid="history-empty">{{ __('audit.empty') }}</p>
            @else
                <ol class="space-y-2 rounded-lg bg-white p-6 text-sm shadow-sm" data-testid="history">
                    @foreach ($history as $entry)
                        <li data-testid="history-entry">
                            <time datetime="{{ $entry->created_at->toIso8601String() }}" class="tabular-nums text-slate-700">{{ $entry->created_at->setTimezone($timezone)->format('d.m.Y H:i') }}</time>
                            · {{ __('audit.events.'.str_replace('.', '_', $entry->event), ['revision' => $entry->data['revision'] ?? '', 'amount' => \App\Modules\Money\Money::fromKurus((int) ($entry->data['amount'] ?? 0))->format()]) }}
                            · {{ __('audit.actor', ['name' => $entry->actor_name, 'role' => $entry->actor_role->label()]) }}
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </section>
</div>
