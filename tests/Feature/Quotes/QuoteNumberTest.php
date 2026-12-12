<?php

use App\Modules\Tenancy\Actions\NextNumber;
use App\Modules\Tenancy\Models\NumberSequence;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use App\Modules\Tenancy\Transaction;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
| BR-2, spec 0002 R-5 / AC-3: per organization and key, in order, never repeated or skipped.
*/
function takeNumber(string $key): int
{
    return app(Transaction::class)->run(fn (): int => app(NextNumber::class)->take($key));
}

it('counts up per organization and key, independently', function () {
    $tenant = app(TenantContext::class);
    [$a, $b] = Organization::factory()->count(2)->create();

    $tenant->set($a);
    expect([takeNumber('quote:2026'), takeNumber('quote:2026'), takeNumber('quote:2025')])->toBe([1, 2, 1]);

    $tenant->set($b);
    expect(takeNumber('quote:2026'))->toBe(1);

    $tenant->set($a);
    expect(takeNumber('quote:2026'))->toBe(3);
});

it('gives the number back when the transaction that took it fails', function () {
    app(TenantContext::class)->set(Organization::factory()->create());
    takeNumber('quote:2026');

    expect(fn () => app(Transaction::class)->run(function (): void {
        app(NextNumber::class)->take('quote:2026');

        throw new RuntimeException('geri al');
    }))->toThrow(RuntimeException::class);

    expect(takeNumber('quote:2026'))->toBe(2);
});

it('refuses to hand out a number outside a transaction', function () {
    // RefreshDatabase keeps the default connection inside a transaction; a fresh connection is not.
    config(['database.connections.outside' => config('database.connections.mysql')]);
    $default = DB::getDefaultConnection();
    DB::setDefaultConnection('outside');

    try {
        expect(fn () => app(NextNumber::class)->take('quote:2026'))->toThrow(LogicException::class);
    } finally {
        DB::setDefaultConnection($default);
        DB::purge('outside');
    }
});

it('locks the counter between reading and writing it, so a second request cannot slip in (R4)', function () {
    // A second connection commits its own organization and counter row, visible to both.
    config(['database.connections.locker' => config('database.connections.mysql')]);
    $locker = DB::connection('locker');
    $organizationId = (int) $locker->table('organizations')->insertGetId([
        'name' => 'Kilit A.Ş.', 'currency' => 'TRY', 'fiscal_year_start_month' => 1,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $locker->table('number_sequences')->insert([
        'organization_id' => $organizationId, 'sequence_key' => 'quote:2026', 'last_value' => 7,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $locker->statement('SET SESSION innodb_lock_wait_timeout = 1');

    // After this request has read the counter and before it writes, the second request tries to
    // take a number too. It must be made to wait; without the lock it would also read 7 and win.
    $secondRequest = null;
    NumberSequence::updating(function () use ($locker, $organizationId, &$secondRequest): void {
        try {
            $locker->table('number_sequences')->where('organization_id', $organizationId)->increment('last_value');
            $secondRequest = 'slipped in';
        } catch (QueryException|DeadlockException $e) {
            $secondRequest = str_contains($e->getMessage(), 'Lock wait timeout') ? 'waited' : $e->getMessage();
        }
    });

    // The committed rows are removed after RefreshDatabase has rolled back, which releases the lock.
    $this->beforeApplicationDestroyed(function () use ($locker, $organizationId): void {
        $locker->table('number_sequences')->where('organization_id', $organizationId)->delete();
        $locker->table('organizations')->where('id', $organizationId)->delete();
        DB::purge('locker');
    });

    try {
        app(TenantContext::class)->set($organizationId);

        expect(takeNumber('quote:2026'))->toBe(8)
            ->and($secondRequest)->toBe('waited');
    } finally {
        NumberSequence::flushEventListeners();
    }
});
