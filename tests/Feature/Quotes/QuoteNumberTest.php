<?php

use App\Modules\Access\Models\User;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Tenancy\Actions\NextNumber;
use App\Modules\Tenancy\Models\NumberSequence;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use App\Modules\Tenancy\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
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

/**
 * A second connection ("another request") and an organization it has committed, visible to both.
 * Its committed rows are removed after RefreshDatabase has rolled back (which releases any lock);
 * the cleanup is registered (through $afterRollback, the test's beforeApplicationDestroyed) before the
 * first insert, so a failed insert leaves nothing behind (review round 1, I-5).
 *
 * @return array{0: Connection, 1: int}
 */
function committedOrganization(Closure $afterRollback): array
{
    config(['database.connections.locker' => config('database.connections.mysql')]);
    $locker = DB::connection('locker');
    $organizationId = null;

    $afterRollback(function () use ($locker, &$organizationId): void {
        if ($organizationId !== null) {
            $locker->table('number_sequences')->where('organization_id', $organizationId)->delete();
            $locker->table('organizations')->where('id', $organizationId)->delete();
        }
        DB::purge('locker');
    });

    $organizationId = (int) $locker->table('organizations')->insertGetId([
        'name' => 'Kilit A.Ş.', 'currency' => 'TRY', 'fiscal_year_start_month' => 1,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return [$locker, $organizationId];
}

it('locks the counter between reading and writing it, so a second request cannot slip in (R4)', function () {
    // A second connection commits its own organization and counter row, visible to both.
    [$locker, $organizationId] = committedOrganization(fn (Closure $cleanup) => $this->beforeApplicationDestroyed($cleanup));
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

    try {
        app(TenantContext::class)->set($organizationId);

        expect(takeNumber('quote:2026'))->toBe(8)
            ->and($secondRequest)->toBe('waited');
    } finally {
        NumberSequence::flushEventListeners();
    }
});

/*
| Numbers as the quote gets them, through CreateDraftQuote (AC-3).
*/
function draftQuoteOn(User $actor, string $date): Quote
{
    return app(CreateDraftQuote::class)->handle($actor, [
        'customerName' => 'Boreas Yapı', 'title' => 'Teklif', 'amount' => '1.000', 'scopeNote' => null, 'quotedOn' => $date,
    ]);
}

it('numbers quotes TKF-<year of the quote date>-NNN per organization (AC-3)', function () {
    $this->travelTo(CarbonImmutable::parse('2026-03-10 12:00', 'Europe/Istanbul'));
    $a = Organization::factory()->create();
    $b = Organization::factory()->create();
    $ownerA = userIn($a);
    $ownerB = userIn($b);

    app(TenantContext::class)->set($a);
    $numbers = [
        draftQuoteOn($ownerA, '2026-03-10')->number,
        draftQuoteOn($ownerA, '2026-01-02')->number,
        draftQuoteOn($ownerA, '2025-12-31')->number,
        draftQuoteOn($ownerA, '2026-03-01')->number,
    ];
    app(TenantContext::class)->set($b);
    $numbers[] = draftQuoteOn($ownerB, '2026-03-10')->number;

    expect($numbers)->toBe(['TKF-2026-001', 'TKF-2026-002', 'TKF-2025-001', 'TKF-2026-003', 'TKF-2026-001']);
});

it('goes past 999 without a fixed width (AC-3)', function () {
    $organization = Organization::factory()->create();
    $owner = userIn($organization);
    app(TenantContext::class)->set($organization);
    app(Transaction::class)->run(function (): void {
        app(NextNumber::class)->take('quote:2026');
        NumberSequence::query()->where('sequence_key', 'quote:2026')->update(['last_value' => 998]);
    });

    expect(draftQuoteOn($owner, '2026-01-05')->number)->toBe('TKF-2026-999')
        ->and(draftQuoteOn($owner, '2026-01-05')->number)->toBe('TKF-2026-1000');
});

it('lets two requests race for the first number of a key: one creates the counter, the other uses it (M-1, plan R4c)', function () {
    [$locker, $organizationId] = committedOrganization(fn (Closure $cleanup) => $this->beforeApplicationDestroyed($cleanup));
    $locker->statement('SET SESSION innodb_lock_wait_timeout = 1');

    // Just before this request inserts the counter row, another request inserts and commits it.
    // It must not be made to wait on a lock this request holds on a row that does not exist yet
    // (a gap lock under REPEATABLE READ, which ends in a deadlock when both insert).
    $otherRequest = null;
    NumberSequence::creating(function () use ($locker, $organizationId, &$otherRequest): void {
        try {
            $locker->table('number_sequences')->insert([
                'organization_id' => $organizationId, 'sequence_key' => 'quote:2026', 'last_value' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $otherRequest = 'created';
        } catch (QueryException|DeadlockException $e) {
            $otherRequest = str_contains($e->getMessage(), 'Lock wait timeout') ? 'waited on a lock' : $e->getMessage();
        }
    });

    try {
        app(TenantContext::class)->set($organizationId);

        expect(takeNumber('quote:2026'))->toBe(2)
            ->and($otherRequest)->toBe('created');
    } finally {
        NumberSequence::flushEventListeners();
    }
});
