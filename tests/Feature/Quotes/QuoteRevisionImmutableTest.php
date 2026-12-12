<?php

use App\Modules\Quotes\Exceptions\RevisionIsImmutable;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Quotes\Models\QuoteRevision;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;

/*
| BR-4; docs/conventions.md, Data rules: a revision is only ever added.
*/
it('refuses to change or delete a revision', function () {
    app(TenantContext::class)->set(Organization::factory()->create());
    Quote::factory()->withAmount(110_000_050)->create();
    $revision = QuoteRevision::query()->sole();

    expect(fn () => $revision->forceFill(['amount' => 1])->save())->toThrow(RevisionIsImmutable::class)
        ->and(fn () => $revision->delete())->toThrow(RevisionIsImmutable::class)
        ->and(QuoteRevision::query()->sole()->amount)->toBe(110_000_050);
});
