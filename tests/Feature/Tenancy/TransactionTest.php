<?php

use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Transaction;

/*
| The transaction gate must hand the callback nothing — no connection to run raw queries with
| (docs/architecture.md, Forbidden dependencies 3; review round 2, L-1).
*/
it('passes no arguments, so no connection, to the callback', function () {
    $received = app(Transaction::class)->run(fn (mixed ...$args): array => $args);

    expect($received)->toBe([]);
});

it('returns the callback result and rolls back when it throws', function () {
    expect(app(Transaction::class)->run(fn (): string => 'sonuç'))->toBe('sonuç');

    expect(fn () => app(Transaction::class)->run(function (): void {
        Organization::factory()->create();

        throw new RuntimeException('geri al');
    }))->toThrow(RuntimeException::class);

    $this->assertDatabaseCount('organizations', 0);
});
