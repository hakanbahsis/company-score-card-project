<div>
    <header class="flex items-center justify-between border-b border-slate-200 bg-white px-8 py-4">
        <div>
            <h1 class="text-xl font-semibold">{{ __('scorecard.title') }}</h1>
            <p class="text-sm text-slate-700" data-testid="organization-name">{{ $organizationName }}</p>
        </div>
        <div class="flex items-center gap-4">
            <p class="text-sm"><span data-testid="user-name">{{ $userName }}</span>
                (<span data-testid="user-role">{{ $roleLabel }}</span>)</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded border border-slate-400 px-3 py-1 text-sm hover:bg-slate-100">{{ __('auth.logout') }}</button>
            </form>
        </div>
    </header>

    <section class="px-8 py-6">
        <p class="mb-4 text-sm text-slate-700" data-testid="vat-note">{{ __('scorecard.vat_note') }}</p>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach ($heroCards as $card)
                <article class="rounded-lg bg-white p-4 shadow-sm" data-testid="hero-card">
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-700">{{ __('scorecard.cards.'.$card) }}</h2>
                    <p class="mt-2 text-slate-700">{{ __('scorecard.empty') }}</p>
                </article>
            @endforeach
        </div>
    </section>
</div>
