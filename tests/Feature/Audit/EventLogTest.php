<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Access\Models\User;
use App\Modules\Audit\Actions\HistoryOf;
use App\Modules\Audit\Actions\RecordEvent;
use App\Modules\Audit\Exceptions\EventLogIsImmutable;
use App\Modules\Audit\Models\EventLog;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use App\Modules\Tenancy\Transaction;
use Illuminate\Support\Facades\DB;

/*
| BR-15; spec 0003 R-6 / AC-4: history entries are appended inside the change's transaction, keep the
| actor as they were, are never changed or deleted, and stay in their organization.
*/
function recordIn(Organization $organization, Quote $quote, string $event, array $data, ?User $actor = null): EventLog
{
    $actor ??= userIn($organization, ['name' => 'Selim Kaya', 'role' => Role::Sales]);
    app(TenantContext::class)->set($organization);

    return app(Transaction::class)->run(fn () => app(RecordEvent::class)->handle($actor, $quote, $event, $data));
}

it('appends an entry with the actor as they were, the data and the time', function () {
    $organization = Organization::factory()->create();
    app(TenantContext::class)->set($organization);
    $quote = Quote::factory()->withAmount(100)->create();
    $actor = userIn($organization, ['name' => 'Selim Kaya', 'role' => Role::Sales]);
    $this->travelTo('2026-06-15 09:30:00');

    $entry = recordIn($organization, $quote, 'quote.revision_added', ['revision' => 1, 'amount' => 105_000_050], $actor);

    // A later rename or role change does not rewrite history (plan 0003 R7).
    $actor->forceFill(['name' => 'Selim Ak', 'role' => Role::Owner])->save();

    $stored = EventLog::query()->sole();
    expect($stored->id)->toBe($entry->id)
        ->and($stored->subject_type)->toBe($quote->getMorphClass())
        ->and($stored->subject_id)->toBe($quote->id)
        ->and($stored->event)->toBe('quote.revision_added')
        // MySQL keeps JSON keys in its own order; the values and their types are what count.
        ->and($stored->data)->toEqual(['revision' => 1, 'amount' => 105_000_050])
        ->and($stored->data['amount'])->toBe(105_000_050)
        ->and($stored->actor_id)->toBe($actor->id)
        ->and($stored->actor_name)->toBe('Selim Kaya')
        ->and($stored->actor_role)->toBe(Role::Sales)
        ->and($stored->created_at->toDateTimeString())->toBe('2026-06-15 09:30:00')
        ->and($stored->organization_id)->toBe($organization->id);
});

it('refuses to record outside a transaction', function () {
    $organization = Organization::factory()->create();
    app(TenantContext::class)->set($organization);
    $quote = Quote::factory()->withAmount(100)->create();
    $actor = userIn($organization);
    app(TenantContext::class)->set($organization);

    // RefreshDatabase keeps the default connection inside a transaction; a fresh connection is not.
    config(['database.connections.outside' => config('database.connections.mysql')]);
    $default = DB::getDefaultConnection();
    DB::setDefaultConnection('outside');

    try {
        expect(fn () => app(RecordEvent::class)->handle($actor, $quote, 'quote.revision_added', []))
            ->toThrow(LogicException::class);
    } finally {
        DB::setDefaultConnection($default);
        DB::purge('outside');
    }
    expect(EventLog::query()->count())->toBe(0);
});

it('never changes or deletes an entry', function (string $change) {
    $organization = Organization::factory()->create();
    app(TenantContext::class)->set($organization);
    $quote = Quote::factory()->withAmount(100)->create();
    $entry = recordIn($organization, $quote, 'quote.revision_added', ['revision' => 1]);

    expect(fn () => $change === 'update' ? $entry->forceFill(['event' => 'x'])->save() : $entry->delete())
        ->toThrow(EventLogIsImmutable::class);
    expect(EventLog::query()->sole()->event)->toBe('quote.revision_added');
})->with(['update', 'delete']);

it('gives the history of one record, newest first, only in its organization', function () {
    $a = Organization::factory()->create();
    $b = Organization::factory()->create();
    app(TenantContext::class)->set($a);
    $quote = Quote::factory()->withAmount(100)->create();
    $other = Quote::factory()->withAmount(100)->create();
    $this->travelTo('2026-06-15 09:00:00');
    $first = recordIn($a, $quote, 'quote.revision_added', ['revision' => 0]);
    recordIn($a, $other, 'quote.revision_added', ['revision' => 0]);
    $this->travelTo('2026-06-15 10:00:00');
    $second = recordIn($a, $quote, 'quote.revision_added', ['revision' => 1]);
    $sameSecond = recordIn($a, $quote, 'quote.revision_added', ['revision' => 2]);

    app(TenantContext::class)->set($b);
    $quoteOfB = Quote::factory()->withAmount(100)->create();
    recordIn($b, $quoteOfB, 'quote.revision_added', ['revision' => 0]);

    app(TenantContext::class)->set($a);
    expect(app(HistoryOf::class)->handle($quote)->pluck('id')->all())->toBe([$sameSecond->id, $second->id, $first->id]);

    app(TenantContext::class)->set($b);
    expect(app(HistoryOf::class)->handle($quote)->all())->toBe([])
        ->and(EventLog::query()->count())->toBe(1);
});
