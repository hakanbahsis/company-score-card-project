<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Access\Models\User;
use App\Modules\Audit\Models\EventLog;
use App\Modules\Quotes\Actions\AddRevision;
use App\Modules\Quotes\Exceptions\QuoteChanged;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Quotes\Models\QuoteRevision;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;

/*
| Spec 0003 R-9 / AC-7: a revision is never overwritten silently and two never get the same number
| (plan 0003 R5: stale form, row lock, unique index).
*/
it('refuses a revision from a form opened before someone else added one; nothing is written', function () {
    $organization = Organization::factory()->create();
    $first = userIn($organization);
    $second = userIn($organization, ['role' => Role::Sales]);
    app(TenantContext::class)->set($organization);
    $quote = Quote::factory()->withAmount(110_000_000)->create();

    // Both opened the form at R0; the first saves.
    app(AddRevision::class)->handle($first, $quote, 0, ['amount' => '1.000.000', 'scopeNote' => null, 'revisedOn' => now('Europe/Istanbul')->toDateString()]);

    expect(fn () => app(AddRevision::class)->handle($second, $quote, 0, ['amount' => '900.000', 'scopeNote' => null, 'revisedOn' => now('Europe/Istanbul')->toDateString()]))
        ->toThrow(QuoteChanged::class);
    expect($quote->revisions()->pluck('revision')->all())->toBe([0, 1])
        ->and(EventLog::query()->count())->toBe(1);
});

it('makes the same user\'s double submit one revision', function () {
    $organization = Organization::factory()->create();
    $owner = userIn($organization);
    app(TenantContext::class)->set($organization);
    $quote = Quote::factory()->withAmount(110_000_000)->create();
    $input = ['amount' => '1.000.000', 'scopeNote' => null, 'revisedOn' => now('Europe/Istanbul')->toDateString()];

    app(AddRevision::class)->handle($owner, $quote, 0, $input);

    expect(fn () => app(AddRevision::class)->handle($owner, $quote, 0, $input))->toThrow(QuoteChanged::class);
    expect(QuoteRevision::query()->count())->toBe(2);
});

it('locks the quote while it adds a revision, so a second request waits instead of slipping in', function () {
    // A second connection commits an organization, a user and a draft quote with R0, visible to both.
    [$locker, $organizationId] = committedOrganization(fn (Closure $cleanup) => $this->beforeApplicationDestroyed($cleanup));
    $now = now();
    $userId = $locker->table('users')->insertGetId(['organization_id' => $organizationId, 'name' => 'Kilit', 'email' => 'kilit@ornek.test',
        'password' => 'x', 'role' => 'owner', 'created_at' => $now, 'updated_at' => $now]);
    $customerId = $locker->table('customers')->insertGetId(['organization_id' => $organizationId, 'name' => 'M', 'name_key' => 'm', 'created_at' => $now, 'updated_at' => $now]);
    $quoteId = $locker->table('quotes')->insertGetId(['organization_id' => $organizationId, 'customer_id' => $customerId, 'number' => 'TKF-2026-001',
        'year' => 2026, 'sequence' => 1, 'title' => 'T', 'status' => 'draft', 'quoted_on' => '2026-01-05', 'created_at' => $now, 'updated_at' => $now]);
    $locker->table('quote_revisions')->insert(['organization_id' => $organizationId, 'quote_id' => $quoteId, 'revision' => 0, 'amount' => 100,
        'revised_on' => '2026-01-05', 'created_at' => $now, 'updated_at' => $now]);
    $locker->statement('SET SESSION innodb_lock_wait_timeout = 1');

    // While this request writes its revision, the second one tries to lock the same quote.
    $secondRequest = null;
    QuoteRevision::creating(function () use ($locker, $quoteId, &$secondRequest): void {
        try {
            $locker->transaction(fn () => $locker->table('quotes')->where('id', $quoteId)->lockForUpdate()->first());
            $secondRequest = 'slipped in';
        } catch (QueryException|DeadlockException $e) {
            $secondRequest = str_contains($e->getMessage(), 'Lock wait timeout') ? 'waited' : $e->getMessage();
        }
    });

    try {
        app(TenantContext::class)->set($organizationId);
        $actor = User::query()->findOrFail($userId);
        $quote = Quote::query()->findOrFail($quoteId);

        expect(app(AddRevision::class)->handle($actor, $quote, 0, ['amount' => '2', 'scopeNote' => null, 'revisedOn' => '2026-01-05'])->revision)->toBe(1)
            ->and($secondRequest)->toBe('waited');
    } finally {
        QuoteRevision::flushEventListeners();
    }
});
